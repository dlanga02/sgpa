<?php

namespace App\Http\Controllers;

use App\Models\Meter;
use App\Models\WaterConnection;
use App\Services\AuditService;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class MeterController extends Controller
{
    public function index(Request $request)
    {
        $meters = Meter::with('connection.customer:id,customer_code,full_name')
            ->when($request->filled('q'), function ($q) use ($request) {
                $like = '%' . $request->q . '%';
                $q->where(function ($w) use ($like) {
                    $w->where('meter_number', 'like', $like)
                        ->orWhere('serial_number', 'like', $like)
                        ->orWhere('brand', 'like', $like)
                        ->orWhereHas('connection', fn ($c) => $c->where('connection_code', 'like', $like));
                });
            })
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('meters.index', ['meters' => $meters, 'statuses' => Meter::STATUSES]);
    }

    public function create(Request $request)
    {
        $connectionId = $request->old('connection_id') ?? $request->query('connection');

        return view('meters.form', [
            'meter'    => new Meter(['initial_reading' => 0, 'installation_date' => now()]),
            'selected' => $this->connectionOption($connectionId),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate($this->rules(), $this->messages());

        $meter = DB::transaction(function () use ($data, $request) {
            $connection = null;
            $date       = $data['installation_date'] ?? now()->toDateString();

            if (! empty($data['connection_id'])) {
                $connection = WaterConnection::lockForUpdate()->findOrFail($data['connection_id']);
                $current    = $connection->activeMeter;

                if ($current) {
                    if (! $request->boolean('replace_current')) {
                        throw ValidationException::withMessages([
                            'connection_id' => "Esta ligação já tem o contador n.º {$current->meter_number}. Marque «Substituir o contador actual» para o trocar.",
                        ]);
                    }

                    $current->update(['status' => 'retirado', 'removal_date' => $date]);

                    AuditService::log('contador.retirado', $current,
                        ['status' => 'activo'],
                        ['status' => 'retirado', 'motivo' => 'substituição', 'removal_date' => $date]);
                }
            }

            $meter = new Meter(Arr::only($data, ['meter_number', 'brand', 'model', 'serial_number']));
            $meter->initial_reading   = $data['initial_reading'] ?? 0;
            $meter->connection_id     = $connection?->id;
            $meter->status            = $connection ? 'activo' : 'em_stock';
            $meter->installation_date = $connection ? $date : null;
            $meter->save();

            return $meter;
        });

        AuditService::log('contador.criado', $meter, [], $meter->only(['meter_number', 'connection_id', 'status', 'initial_reading']));

        return redirect()->route('meters.show', $meter)->with('status', "Contador {$meter->meter_number} registado.");
    }

    public function show(Meter $meter)
    {
        $meter->load('connection.customer');

        return view('meters.show', ['meter' => $meter, 'statuses' => Meter::STATUSES]);
    }

    public function edit(Meter $meter)
    {
        return view('meters.form', ['meter' => $meter, 'selected' => null]);
    }

    public function update(Request $request, Meter $meter)
    {
        $data = $request->validate(
            Arr::only($this->rules($meter), ['meter_number', 'brand', 'model', 'serial_number', 'initial_reading']),
            $this->messages()
        );

        $data['initial_reading'] = $data['initial_reading'] ?? 0;
        $old = $meter->only(array_keys($data));

        $meter->update($data);

        AuditService::log('contador.actualizado', $meter, $old, $meter->only(array_keys($data)));

        return redirect()->route('meters.show', $meter)->with('status', 'Dados do contador guardados.');
    }

    /** Retira o contador da ligação. O registo fica no histórico, nunca é apagado. */
    public function retire(Request $request, Meter $meter)
    {
        if ($meter->status === 'retirado') {
            return back()->with('error', 'Este contador já foi retirado.');
        }

        $rules = ['nullable', 'date', 'before_or_equal:today'];
        if ($meter->installation_date) {
            $rules[] = 'after_or_equal:' . $meter->installation_date->toDateString();
        }

        $data = $request->validate(['removal_date' => $rules], [
            'removal_date.before_or_equal' => 'A data de retirada não pode ser futura.',
            'removal_date.after_or_equal'  => 'A data de retirada não pode ser anterior à instalação.',
        ]);

        $old  = $meter->only(['status', 'removal_date']);
        $date = $data['removal_date'] ?? now()->toDateString();

        $meter->update(['status' => 'retirado', 'removal_date' => $date]);

        AuditService::log('contador.retirado', $meter, $old, ['status' => 'retirado', 'removal_date' => $date]);

        return back()->with('status', "Contador {$meter->meter_number} retirado. O histórico foi mantido.");
    }

    /** Alterna entre activo e avariado. */
    public function toggleFault(Meter $meter)
    {
        if (! in_array($meter->status, ['activo', 'avariado'], true)) {
            return back()->with('error', 'Só é possível marcar avaria num contador instalado.');
        }

        $old = $meter->status;
        $new = $old === 'activo' ? 'avariado' : 'activo';

        $meter->update(['status' => $new]);

        AuditService::log('contador.estado_alterado', $meter, ['status' => $old], ['status' => $new]);

        return back()->with('status', $new === 'avariado' ? 'Contador marcado como avariado.' : 'Contador marcado como activo.');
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
                . ($c->activeMeter ? ' · tem o contador n.º ' . $c->activeMeter->meter_number : ' · sem contador'),
        ] : null;
    }

    private function rules(?Meter $meter = null): array
    {
        return [
            'meter_number'      => ['required', 'string', 'max:50', Rule::unique('meters', 'meter_number')->ignore($meter?->id)],
            'brand'             => ['nullable', 'string', 'max:100'],
            'model'             => ['nullable', 'string', 'max:100'],
            'serial_number'     => ['nullable', 'string', 'max:100'],
            'connection_id'     => ['nullable', 'exists:water_connections,id'],
            'installation_date' => ['nullable', 'date', 'before_or_equal:today'],
            'initial_reading'   => ['nullable', 'numeric', 'min:0', 'max:99999999'],
        ];
    }

    private function messages(): array
    {
        return [
            'meter_number.required'             => 'Indique o número do contador.',
            'meter_number.unique'               => 'Já existe um contador com este número.',
            'connection_id.exists'              => 'Escolha uma ligação válida.',
            'installation_date.date'            => 'Indique uma data válida.',
            'installation_date.before_or_equal' => 'A data de instalação não pode ser futura.',
            'initial_reading.numeric'           => 'A leitura inicial deve ser um número.',
            'initial_reading.min'               => 'A leitura inicial não pode ser negativa.',
            'max.string'                        => 'O texto é demasiado longo (máximo :max caracteres).',
        ];
    }
}
