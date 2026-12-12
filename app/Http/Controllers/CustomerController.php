<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\User;
use App\Services\AuditService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class CustomerController extends Controller
{
    public const PROVINCES = [
        'Maputo Cidade', 'Maputo Província', 'Gaza', 'Inhambane', 'Sofala',
        'Manica', 'Tete', 'Zambézia', 'Nampula', 'Cabo Delgado', 'Niassa',
    ];

    public const DOCUMENT_TYPES = ['BI', 'Passaporte', 'Carta de Condução', 'DIRE', 'Outro'];

    public const STATUSES = [
        'activo'   => 'Activo',
        'suspenso' => 'Suspenso',
        'inactivo' => 'Inactivo',
    ];

    public function index(Request $request)
    {
        $customers = Customer::query()
            ->when($request->filled('q'), fn ($q) => $q->search($request->q))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->when($request->filled('neighborhood'), fn ($q) => $q->where('neighborhood', $request->neighborhood))
            ->orderBy('full_name')
            ->paginate(15)
            ->withQueryString();

        $neighborhoods = Customer::whereNotNull('neighborhood')
            ->where('neighborhood', '!=', '')
            ->distinct()->orderBy('neighborhood')->pluck('neighborhood');

        return view('customers.index', [
            'customers'     => $customers,
            'neighborhoods' => $neighborhoods,
            'statuses'      => self::STATUSES,
        ]);
    }

    public function create()
    {
        return view('customers.form', $this->formData(new Customer(['status' => 'activo'])));
    }

    public function store(Request $request)
    {
        $data = $request->validate($this->rules(), $this->messages());

        // O código só pode ser definido depois de existir o id; por isso grava-se
        // primeiro com um código provisório e actualiza-se na mesma transacção.
        $customer = DB::transaction(function () use ($data) {
            $customer = new Customer($data);
            $customer->customer_code = 'TMP-' . Str::random(20);
            $customer->save();

            $customer->customer_code = 'CLI-' . str_pad((string) $customer->id, 6, '0', STR_PAD_LEFT);
            $customer->save();

            return $customer;
        });

        AuditService::log('consumidor.criado', $customer, [], $customer->only(array_merge(['customer_code'], array_keys($data))));

        return redirect()->route('customers.show', $customer)
            ->with('status', "Consumidor {$customer->customer_code} criado.");
    }

    public function show(Customer $customer)
    {
        return view('customers.show', [
            'customer'    => $customer,
            'connections' => $customer->connections()->with('activeMeter')->orderBy('id')->get(),
            'invoices'    => $customer->invoices()->orderByDesc('id')->limit(5)->get(),
            'portalUser'  => User::where('customer_id', $customer->id)->first(),
            'balance'     => (float) $customer->invoices()->where('status', '!=', 'anulada')->sum('balance'),
            'statuses'    => self::STATUSES,
        ]);
    }

    /** Pesquisa para o selector de consumidores (ligações, pagamentos, etc.). */
    public function lookup(Request $request)
    {
        $term = trim((string) $request->query('q'));

        if (mb_strlen($term) < 2) {
            return response()->json([]);
        }

        $items = Customer::search($term)
            ->where('status', '!=', 'inactivo')
            ->orderBy('full_name')
            ->limit(8)
            ->get(['id', 'customer_code', 'full_name', 'neighborhood'])
            ->map(fn ($c) => [
                'id'       => $c->id,
                'title'    => $c->customer_code . ' · ' . $c->full_name,
                'subtitle' => $c->neighborhood ?: '',
            ]);

        return response()->json($items);
    }

    public function edit(Customer $customer)
    {
        return view('customers.form', $this->formData($customer));
    }

    public function update(Request $request, Customer $customer)
    {
        $data = $request->validate($this->rules($customer), $this->messages());
        $old  = $customer->only(array_keys($data));

        $customer->update($data);

        AuditService::log('consumidor.actualizado', $customer, $old, $customer->only(array_keys($data)));

        return redirect()->route('customers.show', $customer)
            ->with('status', 'Dados do consumidor guardados.');
    }

    private function formData(Customer $customer): array
    {
        return [
            'customer'  => $customer,
            'provinces' => self::PROVINCES,
            'docTypes'  => self::DOCUMENT_TYPES,
            'statuses'  => self::STATUSES,
        ];
    }

    private function rules(?Customer $customer = null): array
    {
        return [
            'full_name'       => ['required', 'string', 'max:255'],
            'document_type'   => ['nullable', Rule::in(self::DOCUMENT_TYPES)],
            'document_number' => ['nullable', 'string', 'max:50'],
            'nuit'            => ['nullable', 'digits:9', Rule::unique('customers', 'nuit')->ignore($customer?->id)],
            'phone'           => ['nullable', 'string', 'max:30'],
            'alternate_phone' => ['nullable', 'string', 'max:30'],
            'email'           => ['nullable', 'email', 'max:255'],
            'province'        => ['nullable', Rule::in(self::PROVINCES)],
            'district'        => ['nullable', 'string', 'max:100'],
            'neighborhood'    => ['required', 'string', 'max:100'],
            'quarter'         => ['nullable', 'string', 'max:100'],
            'address'         => ['nullable', 'string', 'max:255'],
            'status'          => ['required', Rule::in(array_keys(self::STATUSES))],
        ];
    }

    private function messages(): array
    {
        return [
            'full_name.required'    => 'Indique o nome completo.',
            'neighborhood.required' => 'Indique o bairro.',
            'status.required'       => 'Escolha o estado.',
            'nuit.digits'           => 'O NUIT deve ter 9 dígitos.',
            'nuit.unique'           => 'Já existe um consumidor com este NUIT.',
            'email.email'           => 'Indique um email válido.',
            'document_type.in'      => 'Escolha um tipo de documento válido.',
            'province.in'           => 'Escolha uma província válida.',
            'status.in'             => 'Escolha um estado válido.',
            'max.string'            => 'O texto é demasiado longo (máximo :max caracteres).',
        ];
    }
}
