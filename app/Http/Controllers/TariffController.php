<?php

namespace App\Http\Controllers;

use App\Models\Tariff;
use App\Models\WaterConnection;
use App\Services\AuditService;
use App\Services\TariffService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class TariffController extends Controller
{
    public function index()
    {
        $tariffs = Tariff::withCount('rules')->orderBy('tariff_type')->orderByDesc('effective_date')->get();

        return view('tariffs.index', ['tariffs' => $tariffs]);
    }

    public function show(Request $request, Tariff $tariff, TariffService $service)
    {
        $tariff->load('rules');

        $simulation = null;
        if ($request->filled('m3') && is_numeric($request->m3) && $request->m3 >= 0) {
            $m3         = (float) $request->m3;
            $simulation = $service->calculate($tariff, $m3) + ['m3' => $m3];
        }

        return view('tariffs.show', ['tariff' => $tariff, 'simulation' => $simulation]);
    }

    public function create()
    {
        return view('tariffs.form', $this->formData(new Tariff([
            'tariff_type'    => 'Doméstica',
            'mode'           => 'progressiva',
            'status'         => 'activa',
            'fixed_fee'      => 0,
            'service_fee'    => 0,
            'min_billable'   => 0,
            'effective_date' => now(),
        ]), [['min' => 0, 'max' => '', 'price' => '']]));
    }

    public function store(Request $request)
    {
        [$data, $rules] = $this->validated($request);

        $tariff = DB::transaction(function () use ($data, $rules) {
            $tariff = Tariff::create($data);
            $tariff->rules()->createMany($rules);

            return $tariff;
        });

        AuditService::log('tarifa.criada', $tariff, [], $data + ['rules' => $rules]);

        return redirect()->route('tariffs.show', $tariff)->with('status', 'Tarifa criada.');
    }

    public function edit(Tariff $tariff)
    {
        $tariff->load('rules');

        $rows = $tariff->rules->map(fn ($r) => [
            'min'   => (float) $r->min_consumption,
            'max'   => $r->max_consumption === null ? '' : (float) $r->max_consumption,
            'price' => (float) $r->price_per_m3,
        ])->all();

        return view('tariffs.form', $this->formData($tariff, $rows));
    }

    public function update(Request $request, Tariff $tariff)
    {
        [$data, $rules] = $this->validated($request);

        $old = $tariff->only(array_keys($data)) + ['rules' => $tariff->rules()->get(['min_consumption', 'max_consumption', 'price_per_m3'])->toArray()];

        DB::transaction(function () use ($tariff, $data, $rules) {
            $tariff->update($data);
            $tariff->rules()->delete();
            $tariff->rules()->createMany($rules);
        });

        // As facturas já emitidas guardam as suas próprias linhas de cálculo,
        // por isso alterar a tarifa nunca muda facturas antigas.
        AuditService::log('tarifa.actualizada', $tariff, $old, $data + ['rules' => $rules]);

        return redirect()->route('tariffs.show', $tariff)->with('status', 'Tarifa guardada. As facturas já emitidas não são afectadas.');
    }

    private function formData(Tariff $tariff, array $rows): array
    {
        return [
            'tariff'   => $tariff,
            'rows'     => old('rules', $rows),
            'types'    => array_combine(WaterConnection::TYPES, WaterConnection::TYPES),
            'modes'    => Tariff::MODES,
            'statuses' => Tariff::STATUSES,
        ];
    }

    /** @return array{0: array<string, mixed>, 1: array<int, array<string, mixed>>} */
    private function validated(Request $request): array
    {
        $v = $request->validate([
            'name'              => ['required', 'string', 'max:150'],
            'tariff_type'       => ['required', Rule::in(WaterConnection::TYPES)],
            'mode'              => ['required', Rule::in(array_keys(Tariff::MODES))],
            'fixed_fee'         => ['required', 'numeric', 'min:0', 'max:9999999'],
            'service_fee'       => ['required', 'numeric', 'min:0', 'max:9999999'],
            'min_billable'      => ['required', 'numeric', 'min:0', 'max:99999'],
            'effective_date'    => ['required', 'date'],
            'expiry_date'       => ['nullable', 'date', 'after_or_equal:effective_date'],
            'status'            => ['required', Rule::in(array_keys(Tariff::STATUSES))],
            'rules'             => ['required', 'array', 'min:1'],
            'rules.*.min'       => ['required', 'numeric', 'min:0'],
            'rules.*.max'       => ['nullable', 'numeric', 'min:0'],
            'rules.*.price'     => ['required', 'numeric', 'min:0', 'max:9999999'],
        ], [
            'name.required'          => 'Indique o nome da tarifa.',
            'effective_date.required' => 'Indique a data de início de vigência.',
            'expiry_date.after_or_equal' => 'O fim de vigência não pode ser anterior ao início.',
            'rules.required'         => 'Defina pelo menos um escalão.',
            'rules.min'              => 'Defina pelo menos um escalão.',
            'rules.*.min.required'   => 'Indique o consumo inicial de cada escalão.',
            'rules.*.price.required' => 'Indique o preço por m³ de cada escalão.',
            'numeric'                => 'Indique um número válido.',
        ]);

        $rules = collect($v['rules'])
            ->map(fn ($r) => [
                'min_consumption' => (float) $r['min'],
                'max_consumption' => ($r['max'] ?? '') === '' || $r['max'] === null ? null : (float) $r['max'],
                'price_per_m3'    => (float) $r['price'],
            ])
            ->sortBy('min_consumption')
            ->values()
            ->all();

        $this->checkRules($rules);

        $data = collect($v)->except('rules')->all();

        return [$data, $rules];
    }

    /** Os escalões têm de começar em 0, ser contíguos e só o último pode ficar sem limite. */
    private function checkRules(array $rules): void
    {
        $error = null;

        if ((float) $rules[0]['min_consumption'] !== 0.0) {
            $error = 'O primeiro escalão deve começar em 0 m³.';
        }

        foreach ($rules as $i => $r) {
            $isLast = $i === count($rules) - 1;

            if ($r['max_consumption'] === null && ! $isLast) {
                $error = 'Só o último escalão pode ficar sem limite máximo.';
                break;
            }
            if ($r['max_consumption'] !== null && $r['max_consumption'] <= $r['min_consumption']) {
                $error = 'Em cada escalão, o máximo tem de ser maior do que o mínimo.';
                break;
            }
            if ($i > 0 && abs($r['min_consumption'] - $rules[$i - 1]['max_consumption']) > 0.0005) {
                $error = 'Os escalões têm de ser seguidos, sem falhas nem sobreposições: o mínimo de cada um é o máximo do anterior.';
                break;
            }
        }

        if ($error) {
            throw ValidationException::withMessages(['rules' => $error]);
        }
    }
}
