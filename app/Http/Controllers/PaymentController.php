<?php

namespace App\Http\Controllers;

use App\Exceptions\PaymentException;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Payment;
use App\Services\PaymentService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class PaymentController extends Controller
{
    public function index(Request $request)
    {
        $query = Payment::with(['customer:id,customer_code,full_name', 'receiver:id,name', 'receipt:id,payment_id,receipt_number'])
            ->when($request->filled('q'), function ($q) use ($request) {
                $q->where(function ($w) use ($request) {
                    $w->where('payment_number', 'like', '%' . $request->q . '%')
                        ->orWhere('transaction_reference', 'like', '%' . $request->q . '%')
                        ->orWhereHas('customer', fn ($c) => $c->search($request->q));
                });
            })
            ->when($request->filled('method'), fn ($q) => $q->where('payment_method', $request->method))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->when($request->filled('from'), fn ($q) => $q->whereDate('payment_date', '>=', $request->from))
            ->when($request->filled('to'), fn ($q) => $q->whereDate('payment_date', '<=', $request->to));

        $total = (float) (clone $query)->where('status', 'confirmado')->sum('amount');

        return view('payments.index', [
            'payments' => $query->orderByDesc('id')->paginate(15)->withQueryString(),
            'methods'  => Payment::methods(),
            'total'    => $total,
        ]);
    }

    public function create(Request $request)
    {
        $customerId = $request->old('customer_id') ?? $request->query('customer');
        $customer   = $customerId ? Customer::find($customerId) : null;

        return view('payments.form', [
            'selected'    => $customer ? [
                'id'       => $customer->id,
                'title'    => $customer->customer_code . ' · ' . $customer->full_name,
                'subtitle' => $customer->neighborhood ?: '',
            ] : null,
            'methods'     => Payment::methods(),
            'cashMethod'  => Payment::CASH_METHOD,
            'key'         => (string) Str::uuid(),
            'preselected' => array_map('strval', (array) ($request->query('invoice') ? [$request->query('invoice')] : [])),
        ]);
    }

    /** Facturas por pagar de um consumidor (JSON, para o formulário). */
    public function openInvoices(Request $request)
    {
        Invoice::markOverdue();

        $customerId = (int) $request->query('customer');

        $invoices = Invoice::where('customer_id', $customerId)->open()
            ->orderBy('due_date')->orderBy('id')
            ->get(['id', 'invoice_number', 'billing_period', 'due_date', 'balance', 'status'])
            ->map(fn ($i) => [
                'id'      => $i->id,
                'number'  => $i->invoice_number,
                'period'  => $i->billing_period,
                'due'     => $i->due_date?->format('d/m/Y'),
                'balance' => (float) $i->balance,
                'status'  => $i->status,
            ]);

        $advance = (float) Payment::where('customer_id', $customerId)->where('status', 'confirmado')->sum('unallocated_amount');

        return response()->json(['invoices' => $invoices, 'advance' => $advance]);
    }

    public function store(Request $request, PaymentService $service)
    {
        $data = $request->validate([
            'customer_id'           => ['required', 'exists:customers,id'],
            'amount'                => ['required', 'numeric', 'gt:0', 'max:99999999'],
            'payment_method'        => ['required', Rule::in(Payment::methods())],
            'transaction_reference' => ['nullable', 'string', 'max:100'],
            'invoice_ids'           => ['nullable', 'array'],
            'invoice_ids.*'         => ['integer'],
            'notes'                 => ['nullable', 'string', 'max:500'],
            'idempotency_key'       => ['nullable', 'string', 'max:64'],
        ], [
            'customer_id.required'    => 'Escolha o consumidor.',
            'amount.required'         => 'Indique o valor recebido.',
            'amount.gt'               => 'O valor deve ser maior que zero.',
            'payment_method.in'       => 'Escolha um método de pagamento válido.',
            'numeric'                 => 'Indique um valor válido.',
        ]);

        try {
            $payment = $service->register(
                Customer::findOrFail($data['customer_id']),
                (float) $data['amount'],
                $data['payment_method'],
                $data['transaction_reference'] ?? null,
                ! empty($data['invoice_ids']) ? array_map('intval', $data['invoice_ids']) : null,
                $request->user(),
                $data['notes'] ?? null,
                $data['idempotency_key'] ?? null
            );
        } catch (PaymentException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        if (! $payment->wasRecentlyCreated) {
            return redirect()->route('payments.show', $payment)
                ->with('status', 'Este pagamento já tinha sido registado. Não foi duplicado.');
        }

        $message = "Pagamento {$payment->payment_number} registado. Recibo {$payment->receipt?->receipt_number} emitido.";

        $redirect = redirect()->route('payments.show', $payment)->with('status', $message);

        return $payment->unallocated_amount > 0
            ? $redirect->with('error', 'Sobraram ' . number_format($payment->unallocated_amount, 2, ',', ' ') . ' MT como pagamento antecipado: serão abatidos à próxima factura.')
            : $redirect;
    }

    public function show(Payment $payment)
    {
        $payment->load(['customer', 'receiver', 'reverser', 'session', 'receipt', 'allocations.invoice']);

        return view('payments.show', ['payment' => $payment]);
    }

    public function reverse(Request $request, Payment $payment, PaymentService $service)
    {
        $data = $request->validate([
            'reversal_reason' => ['required', 'string', 'max:255'],
            'password'        => ['required', 'current_password'],
        ], [
            'reversal_reason.required'      => 'Indique o motivo do estorno.',
            'password.required'             => 'Confirme a sua palavra-passe para autorizar o estorno.',
            'password.current_password'     => 'A palavra-passe está incorrecta.',
        ]);

        try {
            $service->reverse($payment, $request->user(), $data['reversal_reason']);
        } catch (PaymentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('status', 'Pagamento estornado. O saldo das facturas foi reposto e o histórico ficou guardado.');
    }
}
