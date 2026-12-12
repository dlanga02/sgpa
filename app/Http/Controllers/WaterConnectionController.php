<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\WaterConnection;
use App\Services\AuditService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class WaterConnectionController extends Controller
{
    public function index(Request $request)
    {
        $connections = WaterConnection::with(['customer:id,customer_code,full_name', 'activeMeter'])
            ->when($request->filled('q'), function ($q) use ($request) {
                $like = '%' . $request->q . '%';
                $q->where(function ($w) use ($like, $request) {
                    $w->where('connection_code', 'like', $like)
                        ->orWhere('address', 'like', $like)
                        ->orWhereHas('customer', fn ($c) => $c->search($request->q));
                });
            })
            ->when($request->filled('type'), fn ($q) => $q->where('connection_type', $request->type))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->when($request->filled('neighborhood'), fn ($q) => $q->where('neighborhood', $request->neighborhood))
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        $neighborhoods = WaterConnection::whereNotNull('neighborhood')
            ->where('neighborhood', '!=', '')
            ->distinct()->orderBy('neighborhood')->pluck('neighborhood');

        return view('connections.index', [
            'connections'   => $connections,
            'neighborhoods' => $neighborhoods,
            'types'         => WaterConnection::TYPES,
            'statuses'      => WaterConnection::STATUSES,
        ]);
    }

    public function create(Request $request)
    {
        $customerId = $request->old('customer_id') ?? $request->query('customer');
        $customer   = $customerId ? Customer::find($customerId) : null;

        $connection = new WaterConnection([
            'connection_type'   => 'Doméstica',
            'status'            => 'activa',
            'installation_date' => now(),
            'address'           => $customer?->address,
            'neighborhood'      => $customer?->neighborhood,
        ]);

        return view('connections.form', [
            'connection' => $connection,
            'selected'   => $this->customerOption($customer),
            'types'      => WaterConnection::TYPES,
            'statuses'   => WaterConnection::STATUSES,
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate($this->rules(true), $this->messages());

        // Tal como nos consumidores: grava-se com código provisório e acerta-se
        // o código definitivo logo a seguir, dentro da mesma transacção.
        $connection = DB::transaction(function () use ($data) {
            $connection = new WaterConnection($data);
            $connection->connection_code = 'TMP-' . Str::random(20);
            $connection->save();

            $connection->connection_code = 'LIG-' . str_pad((string) $connection->id, 6, '0', STR_PAD_LEFT);
            $connection->save();

            return $connection;
        });

        AuditService::log('ligacao.criada', $connection, [], $connection->only(array_merge(['connection_code'], array_keys($data))));

        return redirect()->route('connections.show', $connection)
            ->with('status', "Ligação {$connection->connection_code} criada. Falta instalar o contador.");
    }

    public function show(WaterConnection $connection)
    {
        $connection->load(['customer', 'activeMeter', 'meters']);

        return view('connections.show', [
            'connection' => $connection,
            'statuses'   => WaterConnection::STATUSES,
        ]);
    }

    public function edit(WaterConnection $connection)
    {
        $connection->load('customer');

        return view('connections.form', [
            'connection' => $connection,
            'selected'   => null,
            'types'      => WaterConnection::TYPES,
            'statuses'   => WaterConnection::STATUSES,
        ]);
    }

    public function update(Request $request, WaterConnection $connection)
    {
        $data = $request->validate($this->rules(false), $this->messages());
        $old  = $connection->only(array_keys($data));

        $connection->update($data);

        AuditService::log('ligacao.actualizada', $connection, $old, $connection->only(array_keys($data)));

        return redirect()->route('connections.show', $connection)->with('status', 'Dados da ligação guardados.');
    }

    /** Pesquisa para o selector de ligações (usado nos contadores e, mais tarde, nas leituras). */
    public function lookup(Request $request)
    {
        $term = trim((string) $request->query('q'));

        if (mb_strlen($term) < 2) {
            return response()->json([]);
        }

        $like = '%' . $term . '%';

        $items = WaterConnection::with(['customer:id,full_name', 'activeMeter'])
            ->where(function ($w) use ($like, $term) {
                $w->where('connection_code', 'like', $like)
                    ->orWhere('address', 'like', $like)
                    ->orWhereHas('customer', fn ($c) => $c->search($term));
            })
            ->orderBy('connection_code')
            ->limit(8)
            ->get()
            ->map(fn ($c) => [
                'id'       => $c->id,
                'title'    => $c->connection_code . ' · ' . ($c->customer?->full_name ?? 'sem consumidor'),
                'subtitle' => trim(($c->neighborhood ?: '') . ($c->address ? ', ' . $c->address : ''))
                    . ($c->activeMeter ? ' · tem o contador n.º ' . $c->activeMeter->meter_number : ' · sem contador'),
            ]);

        return response()->json($items);
    }

    private function customerOption(?Customer $customer): ?array
    {
        return $customer ? [
            'id'       => $customer->id,
            'title'    => $customer->customer_code . ' · ' . $customer->full_name,
            'subtitle' => $customer->neighborhood ?: '',
        ] : null;
    }

    private function rules(bool $creating): array
    {
        $rules = [
            'connection_type'   => ['required', Rule::in(WaterConnection::TYPES)],
            'address'           => ['required', 'string', 'max:255'],
            'neighborhood'      => ['required', 'string', 'max:100'],
            'installation_date' => ['nullable', 'date', 'before_or_equal:today'],
            'status'            => ['required', Rule::in(array_keys(WaterConnection::STATUSES))],
            'latitude'          => ['nullable', 'numeric', 'between:-90,90'],
            'longitude'         => ['nullable', 'numeric', 'between:-180,180'],
        ];

        if ($creating) {
            $rules['customer_id'] = [
                'required',
                Rule::exists('customers', 'id')->where(fn ($q) => $q->where('status', '!=', 'inactivo')),
            ];
        }

        return $rules;
    }

    private function messages(): array
    {
        return [
            'customer_id.required'      => 'Escolha o consumidor desta ligação.',
            'customer_id.exists'        => 'Escolha um consumidor activo.',
            'connection_type.required'  => 'Escolha o tipo de ligação.',
            'address.required'          => 'Indique o endereço da ligação.',
            'neighborhood.required'     => 'Indique o bairro.',
            'installation_date.date'    => 'Indique uma data válida.',
            'installation_date.before_or_equal' => 'A data de instalação não pode ser futura.',
            'latitude.between'          => 'A latitude deve estar entre -90 e 90.',
            'longitude.between'         => 'A longitude deve estar entre -180 e 180.',
            'numeric'                   => 'Indique um número válido.',
            'max.string'                => 'O texto é demasiado longo (máximo :max caracteres).',
        ];
    }
}
