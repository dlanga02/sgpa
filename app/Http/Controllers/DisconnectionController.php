<?php

namespace App\Http\Controllers;

use App\Models\Disconnection;
use App\Models\Invoice;
use App\Models\Penalty;
use App\Models\Setting;
use App\Models\WaterConnection;
use App\Services\AuditService;
use App\Services\DebtService;
use App\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class DisconnectionController extends Controller
{
    public function index(Request $request)
    {
        $items = Disconnection::with(['connection:id,connection_code,address', 'customer:id,customer_code,full_name', 'reconnection:id,disconnection_id'])
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->when($request->filled('q'), function ($q) use ($request) {
                $q->where(function ($w) use ($request) {
                    $w->whereHas('connection', fn ($c) => $c->where('connection_code', 'like', '%' . $request->q . '%'))
                        ->orWhereHas('customer', fn ($c) => $c->search($request->q));
                });
            })
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('disconnections.index', ['items' => $items]);
    }

    public function create(Request $request)
    {
        $connection = ($id = $request->old('connection_id') ?? $request->query('connection'))
            ? WaterConnection::with('customer:id,full_name')->find($id)
            : null;

        return view('disconnections.form', [
            'selected' => $connection ? [
                'id'       => $connection->id,
                'title'    => $connection->connection_code . ' · ' . ($connection->customer?->full_name ?? 'sem consumidor'),
                'subtitle' => trim(($connection->neighborhood ?: '') . ($connection->address ? ', ' . $connection->address : '')),
            ] : null,
            'reasons'  => Disconnection::REASONS,
        ]);
    }

    public function store(Request $request, DebtService $debts)
    {
        $data = $request->validate([
            'connection_id' => ['required', 'exists:water_connections,id'],
            'reason_type'   => ['required', Rule::in(array_keys(Disconnection::REASONS))],
            'reason'        => ['required', 'string', 'max:255'],
            'notes'         => ['nullable', 'string', 'max:500'],
        ], [
            'connection_id.required' => 'Escolha a ligação a cortar.',
            'reason.required'        => 'Descreva o motivo do corte.',
        ]);

        $connection = WaterConnection::with('customer')->findOrFail($data['connection_id']);

        if ($connection->status === 'cortada') {
            return back()->withInput()->with('error', 'Esta ligação já está cortada.');
        }

        if (Disconnection::where('connection_id', $connection->id)->where('status', 'ordenado')->exists()) {
            return back()->withInput()->with('error', 'Já existe uma ordem de corte pendente para esta ligação.');
        }

        $overdue = $connection->customer ? $debts->overdueFor($connection->customer_id) : 0.0;

        if ($data['reason_type'] === 'falta_pagamento' && $overdue <= 0) {
            return back()->withInput()->with('error', 'O consumidor não tem facturas vencidas. Um corte por falta de pagamento exige dívida vencida.');
        }

        $item = Disconnection::create([
            'connection_id' => $connection->id,
            'customer_id'   => $connection->customer_id,
            'reason_type'   => $data['reason_type'],
            'reason'        => $data['reason'],
            'notes'         => $data['notes'] ?? null,
            'debt_at_order' => $overdue,
            'ordered_by'    => $request->user()->id,
            'status'        => 'ordenado',
        ]);

        AuditService::log('corte.ordenado', $item, [], $item->only(['connection_id', 'reason_type', 'reason', 'debt_at_order']));

        return redirect()->route('disconnections.show', $item)->with('status', 'Ordem de corte registada. Falta a execução no terreno.');
    }

    public function show(Disconnection $disconnection)
    {
        $disconnection->load(['connection', 'customer', 'orderer', 'executor', 'canceller', 'reconnection']);

        return view('disconnections.show', ['item' => $disconnection]);
    }

    public function execute(Request $request, Disconnection $disconnection)
    {
        $data = $request->validate([
            'executed_date' => ['required', 'date', 'before_or_equal:today'],
            'photo'         => ['nullable', 'image', 'max:4096'],
            'notes'         => ['nullable', 'string', 'max:500'],
        ], [
            'executed_date.required' => 'Indique a data da execução.',
            'photo.image'            => 'A fotografia deve ser uma imagem.',
        ]);

        if ($disconnection->status !== 'ordenado') {
            return back()->with('error', 'Esta ordem já foi tratada.');
        }

        DB::transaction(function () use ($request, $disconnection, $data) {
            $fee = round((float) Setting::get('fees.disconnection', 0), 2);

            $disconnection->update([
                'status'      => 'executado',
                'executed_by' => $request->user()->id,
                'executed_at' => $data['executed_date'] . ' ' . now()->format('H:i:s'),
                'photo_path'  => $request->file('photo')?->store('disconnections', 'public'),
                'fee_amount'  => $fee,
                'notes'       => trim(($disconnection->notes ? $disconnection->notes . "\n" : '') . ($data['notes'] ?? '')) ?: null,
            ]);

            WaterConnection::whereKey($disconnection->connection_id)->update(['status' => 'cortada']);

            if ($fee > 0) {
                Penalty::create([
                    'customer_id' => $disconnection->customer_id,
                    'type'        => 'taxa_corte',
                    'description' => 'Taxa de corte da ligação ' . $disconnection->connection?->connection_code,
                    'amount'      => $fee,
                    'status'      => 'pendente',
                    'created_by'  => $request->user()->id,
                ]);
            }

            AuditService::log('corte.executado', $disconnection, ['status' => 'ordenado'], ['status' => 'executado', 'taxa' => $fee]);

            NotificationService::notify(
                $disconnection->customer_id,
                'corte_executado',
                'Ligação cortada',
                'O fornecimento de água da sua ligação ' . $disconnection->connection?->connection_code . ' foi cortado. Regularize a situação para pedir o restabelecimento.',
                ['disconnection_id' => $disconnection->id]
            );
        });

        return back()->with('status', 'Corte executado e ligação marcada como cortada.');
    }

    public function cancel(Request $request, Disconnection $disconnection)
    {
        $data = $request->validate(
            ['cancel_reason' => ['required', 'string', 'max:255']],
            ['cancel_reason.required' => 'Indique o motivo do cancelamento.']
        );

        if ($disconnection->status !== 'ordenado') {
            return back()->with('error', 'Só se podem cancelar ordens ainda por executar.');
        }

        $disconnection->update([
            'status'        => 'cancelado',
            'cancelled_by'  => $request->user()->id,
            'cancelled_at'  => now(),
            'cancel_reason' => $data['cancel_reason'],
        ]);

        AuditService::log('corte.cancelado', $disconnection, ['status' => 'ordenado'], ['status' => 'cancelado', 'motivo' => $data['cancel_reason']]);

        return back()->with('status', 'Ordem de corte cancelada.');
    }

    public function photo(Disconnection $disconnection)
    {
        abort_unless($disconnection->photo_path && Storage::disk('public')->exists($disconnection->photo_path), 404);

        return Storage::disk('public')->response($disconnection->photo_path);
    }
}
