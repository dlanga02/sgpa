<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\MeterReading;
use App\Models\WaterConnection;
use App\Services\AuditService;
use App\Services\ReadingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class ReadingController extends Controller
{
    public function index(Request $request)
    {
        $readings = MeterReading::with(['meter:id,meter_number', 'connection.customer:id,customer_code,full_name', 'reader:id,name'])
            ->when($request->filled('period'), fn ($q) => $q->where('billing_period', $request->period))
            ->when($request->filled('type'), fn ($q) => $q->where('reading_type', $request->type))
            ->when($request->boolean('abnormal'), fn ($q) => $q->where('is_abnormal', true))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->when($request->filled('q'), function ($q) use ($request) {
                $like = '%' . $request->q . '%';
                $q->where(function ($w) use ($like, $request) {
                    $w->whereHas('connection', fn ($c) => $c->where('connection_code', 'like', $like)
                            ->orWhereHas('customer', fn ($cc) => $cc->search($request->q)))
                        ->orWhereHas('meter', fn ($m) => $m->where('meter_number', 'like', $like));
                });
            })
            ->orderByDesc('reading_date')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('readings.index', ['readings' => $readings]);
    }

    /** Ligações com contador instalado que ainda não têm leitura válida no período. */
    public function pending(Request $request)
    {
        $period = $request->input('period', now()->format('Y-m'));

        $connections = WaterConnection::with(['customer:id,customer_code,full_name', 'activeMeter'])
            ->where('status', 'activa')
            ->whereHas('activeMeter')
            ->whereDoesntHave('readings', fn ($q) => $q->where('billing_period', $period)->where('status', 'valida'))
            ->when($request->filled('neighborhood'), fn ($q) => $q->where('neighborhood', $request->neighborhood))
            ->orderBy('neighborhood')
            ->orderBy('connection_code')
            ->paginate(20)
            ->withQueryString();

        $neighborhoods = WaterConnection::whereNotNull('neighborhood')->where('neighborhood', '!=', '')
            ->distinct()->orderBy('neighborhood')->pluck('neighborhood');

        return view('readings.pending', [
            'connections'   => $connections,
            'period'        => $period,
            'neighborhoods' => $neighborhoods,
        ]);
    }

    public function create(Request $request)
    {
        $connection = $request->old('connection_id') ?? $request->query('connection');

        return view('readings.form', [
            'selected' => $this->connectionOption($connection),
            'period'   => $request->query('period', now()->format('Y-m')),
        ]);
    }

    public function store(Request $request, ReadingService $service)
    {
        $data = $request->validate([
            'connection_id'         => ['required', 'exists:water_connections,id'],
            'billing_period'        => ['required', 'regex:/^\d{4}-(0[1-9]|1[0-2])$/'],
            'reading_date'          => ['required', 'date', 'before_or_equal:today'],
            'reading_type'          => ['required', Rule::in(array_keys(MeterReading::TYPES))],
            'current_reading'       => ['required_if:reading_type,real', 'nullable', 'numeric', 'min:0', 'max:99999999'],
            'estimated_consumption' => ['nullable', 'numeric', 'min:0'],
            'notes'                 => ['nullable', 'string', 'max:500'],
            'photo'                 => ['nullable', 'image', 'max:4096'],
            'authorize_reset'       => ['nullable', 'boolean'],
            'reset_reason'          => ['nullable', 'string', 'max:255'],
            'manual_consumption'    => ['nullable', 'numeric', 'min:0'],
        ], [
            'connection_id.required'         => 'Escolha a ligação.',
            'billing_period.regex'           => 'Indique o período no formato mês/ano.',
            'reading_date.required'          => 'Indique a data da leitura.',
            'reading_date.before_or_equal'   => 'A data da leitura não pode ser futura.',
            'current_reading.required_if'    => 'Indique a leitura actual do contador.',
            'photo.image'                    => 'A fotografia deve ser uma imagem.',
            'photo.max'                      => 'A fotografia não pode ter mais de 4 MB.',
            'numeric'                        => 'Indique um número válido.',
        ]);

        $reading = $service->record(
            $data,
            $request->user(),
            $request->user()->can('readings.authorize'),
            $request->file('photo')
        );

        $message = 'Leitura registada: consumo de ' . number_format($reading->consumption, 3, ',', ' ') . ' m³.';

        $redirect = redirect()->route('readings.show', $reading)->with('status', $message);

        return $reading->is_abnormal
            ? $redirect->with('error', 'Atenção, leitura anormal. ' . $reading->abnormal_reason)
            : $redirect;
    }

    public function show(MeterReading $reading)
    {
        $reading->load(['meter', 'connection.customer', 'reader']);

        return view('readings.show', [
            'reading'  => $reading,
            'invoice'  => Invoice::where('reading_id', $reading->id)->where('status', '!=', 'anulada')->first(),
            'invoiced' => $this->isInvoiced($reading),
        ]);
    }

    public function photo(MeterReading $reading)
    {
        abort_unless($reading->photo_path && Storage::disk('public')->exists($reading->photo_path), 404);

        return Storage::disk('public')->response($reading->photo_path);
    }

    /** Anula a leitura (nunca a apaga) para que possa ser registada de novo. */
    public function void(Request $request, MeterReading $reading)
    {
        $data = $request->validate(
            ['void_reason' => ['required', 'string', 'max:255']],
            ['void_reason.required' => 'Indique o motivo da anulação.']
        );

        if ($reading->status === 'anulada') {
            return back()->with('error', 'Esta leitura já foi anulada.');
        }

        if ($this->isInvoiced($reading)) {
            return back()->with('error', 'Esta leitura já foi facturada. Anule primeiro a factura.');
        }

        $reading->update([
            'status'      => 'anulada',
            'void_reason' => $data['void_reason'],
            'voided_by'   => $request->user()->id,
            'voided_at'   => now(),
        ]);

        AuditService::log('leitura.anulada', $reading, ['status' => 'valida'], ['status' => 'anulada', 'motivo' => $data['void_reason']]);

        return back()->with('status', 'Leitura anulada. Pode registar uma nova para o mesmo período.');
    }

    /** Dados para o formulário: contador, leitura anterior e média, assim que se escolhe a ligação. */
    public function context(Request $request, ReadingService $service)
    {
        $connection = WaterConnection::with(['customer:id,full_name', 'activeMeter'])->find($request->query('connection'));

        if (! $connection) {
            return response()->json(['ok' => false, 'message' => 'Ligação não encontrada.']);
        }

        $meter = $connection->activeMeter;

        if (! $meter) {
            return response()->json(['ok' => false, 'message' => 'Esta ligação não tem contador instalado.']);
        }

        $period = (string) $request->query('period', now()->format('Y-m'));

        return response()->json([
            'ok'          => true,
            'meter'       => $meter->meter_number,
            'previous'    => $service->previousReading($meter),
            'average'     => $service->averageConsumption($meter),
            'duplicate'   => $service->duplicateExists($meter->id, $period),
            'faulty'      => $meter->status === 'avariado',
        ]);
    }

    private function isInvoiced(MeterReading $reading): bool
    {
        return Schema::hasTable('invoices')
            && DB::table('invoices')->where('reading_id', $reading->id)->where('status', '!=', 'anulada')->exists();
    }

    private function connectionOption($id): ?array
    {
        if (! $id) {
            return null;
        }

        $c = WaterConnection::with(['customer:id,full_name', 'activeMeter'])->find($id);

        return $c ? [
            'id'       => $c->id,
            'title'    => $c->connection_code . ' · ' . ($c->customer?->full_name ?? 'sem consumidor'),
            'subtitle' => trim(($c->neighborhood ?: '') . ($c->address ? ', ' . $c->address : ''))
                . ($c->activeMeter ? ' · contador n.º ' . $c->activeMeter->meter_number : ' · sem contador'),
        ] : null;
    }
}
