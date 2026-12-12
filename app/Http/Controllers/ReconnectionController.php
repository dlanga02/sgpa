<?php

namespace App\Http\Controllers;

use App\Models\Disconnection;
use App\Models\Penalty;
use App\Models\Reconnection;
use App\Models\Setting;
use App\Models\WaterConnection;
use App\Services\AuditService;
use App\Services\DebtService;
use App\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class ReconnectionController extends Controller
{
    public function index(Request $request)
    {
        $items = Reconnection::with(['connection:id,connection_code,address', 'customer:id,customer_code,full_name', 'executor:id,name'])
            ->when($request->filled('q'), function ($q) use ($request) {
                $q->where(function ($w) use ($request) {
                    $w->whereHas('connection', fn ($c) => $c->where('connection_code', 'like', '%' . $request->q . '%'))
                        ->orWhereHas('customer', fn ($c) => $c->search($request->q));
                });
            })
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('reconnections.index', ['items' => $items]);
    }

    public function create(Request $request, DebtService $debts)
    {
        $options = Disconnection::with(['connection:id,connection_code', 'customer:id,full_name'])
            ->where('status', 'executado')
            ->whereNotIn('id', Reconnection::select('disconnection_id'))
            ->orderByDesc('id')
            ->get()
            ->mapWithKeys(fn ($d) => [$d->id => $d->connection?->connection_code . ' · ' . $d->customer?->full_name . ' (cortada em ' . $d->executed_at?->format('d/m/Y') . ')']);

        $chosen = $request->old('disconnection_id') ?? $request->query('disconnection');
        $debt   = 0.0;

        if ($chosen && ($d = Disconnection::find($chosen))) {
            $debt = $debts->overdueFor($d->customer_id);
        }

        return view('reconnections.form', [
            'options' => $options,
            'chosen'  => $chosen,
            'debt'    => $debt,
            'fee'     => (float) Setting::get('fees.reconnection', 0),
        ]);
    }

    public function store(Request $request, DebtService $debts)
    {
        $data = $request->validate([
            'disconnection_id'     => ['required', 'exists:disconnections,id'],
            'executed_date'        => ['required', 'date', 'before_or_equal:today'],
            'photo'                => ['nullable', 'image', 'max:4096'],
            'notes'                => ['nullable', 'string', 'max:500'],
            'authorize_with_debt'  => ['nullable', 'boolean'],
            'authorization_reason' => ['nullable', 'string', 'max:255'],
        ], [
            'disconnection_id.required' => 'Escolha a ligação cortada.',
            'executed_date.required'    => 'Indique a data do restabelecimento.',
        ]);

        $disconnection = Disconnection::with('connection')->findOrFail($data['disconnection_id']);

        if ($disconnection->status !== 'executado') {
            return back()->withInput()->with('error', 'Só se restabelecem ligações com corte executado.');
        }

        if (Reconnection::where('disconnection_id', $disconnection->id)->exists()) {
            return back()->withInput()->with('error', 'Esta ligação já foi restabelecida.');
        }

        $debt = $debts->overdueFor($disconnection->customer_id);

        if ($debt > 0 && (empty($data['authorize_with_debt']) || trim((string) ($data['authorization_reason'] ?? '')) === '')) {
            return back()->withInput()->with('error', 'O consumidor tem ' . number_format($debt, 2, ',', ' ')
                . ' MT vencidos. Para restabelecer com dívida, marque a autorização e indique o motivo.');
        }

        $item = DB::transaction(function () use ($request, $disconnection, $data, $debt) {
            $fee = round((float) Setting::get('fees.reconnection', 0), 2);

            $item = Reconnection::create([
                'disconnection_id'     => $disconnection->id,
                'connection_id'        => $disconnection->connection_id,
                'customer_id'          => $disconnection->customer_id,
                'debt_at_reconnection' => $debt,
                'authorized_with_debt' => $debt > 0,
                'authorization_reason' => $debt > 0 ? $data['authorization_reason'] : null,
                'fee_amount'           => $fee,
                'notes'                => $data['notes'] ?? null,
                'photo_path'           => $request->file('photo')?->store('reconnections', 'public'),
                'executed_by'          => $request->user()->id,
                'executed_at'          => $data['executed_date'] . ' ' . now()->format('H:i:s'),
                'status'               => 'executado',
            ]);

            WaterConnection::whereKey($disconnection->connection_id)->update(['status' => 'activa']);

            if ($fee > 0) {
                Penalty::create([
                    'customer_id' => $disconnection->customer_id,
                    'type'        => 'taxa_religacao',
                    'description' => 'Taxa de religação da ligação ' . $disconnection->connection?->connection_code,
                    'amount'      => $fee,
                    'status'      => 'pendente',
                    'created_by'  => $request->user()->id,
                ]);
            }

            AuditService::log('restabelecimento.executado', $item, [], $item->only([
                'disconnection_id', 'connection_id', 'debt_at_reconnection', 'authorized_with_debt', 'authorization_reason', 'fee_amount',
            ]));

            NotificationService::notify(
                $disconnection->customer_id,
                'restabelecimento',
                'Ligação restabelecida',
                'O fornecimento de água da ligação ' . $disconnection->connection?->connection_code . ' foi restabelecido.',
                ['reconnection_id' => $item->id]
            );

            return $item;
        });

        return redirect()->route('reconnections.index')->with('status', 'Ligação ' . $disconnection->connection?->connection_code . ' restabelecida.');
    }

    public function photo(Reconnection $reconnection)
    {
        abort_unless($reconnection->photo_path && Storage::disk('public')->exists($reconnection->photo_path), 404);

        return Storage::disk('public')->response($reconnection->photo_path);
    }
}
