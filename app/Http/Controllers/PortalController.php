<?php

namespace App\Http\Controllers;

use App\Models\Complaint;
use App\Models\Customer;
use App\Models\CustomerNotification;
use App\Models\Invoice;
use App\Models\MeterReading;
use App\Models\Payment;
use App\Models\Receipt;
use App\Services\AuditService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Portal do consumidor: cada pessoa só vê os seus próprios dados. */
class PortalController extends Controller
{
    public function home(Request $request)
    {
        $customer = $this->customer($request);
        Invoice::markOverdue();

        $open = Invoice::where('customer_id', $customer->id)->open()->orderBy('due_date')->get();

        return view('portal.home', [
            'customer'    => $customer,
            'balance'     => round((float) $open->sum('balance'), 2),
            'overdue'     => round((float) $open->where('status', 'vencida')->sum('balance'), 2),
            'next'        => $open->first(),
            'lastInvoice' => Invoice::where('customer_id', $customer->id)->where('status', '!=', 'anulada')->orderByDesc('id')->first(),
            'lastPayment' => Payment::where('customer_id', $customer->id)->where('status', 'confirmado')->orderByDesc('id')->first(),
            'connections' => $customer->connections()->with('activeMeter')->get(),
            'unread'      => CustomerNotification::where('customer_id', $customer->id)->whereNull('read_at')->count(),
        ]);
    }

    public function invoices(Request $request)
    {
        $customer = $this->customer($request);
        Invoice::markOverdue();

        $invoices = Invoice::where('customer_id', $customer->id)
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->orderByDesc('id')
            ->paginate(12)
            ->withQueryString();

        return view('portal.invoices', ['invoices' => $invoices, 'statuses' => Invoice::STATUSES]);
    }

    public function invoice(Request $request, Invoice $invoice)
    {
        $this->ownInvoice($request, $invoice);
        $invoice->load(['items', 'connection', 'reading']);

        return view('portal.invoice', ['invoice' => $invoice]);
    }

    public function invoicePdf(Request $request, Invoice $invoice)
    {
        $this->ownInvoice($request, $invoice);

        return app(InvoiceController::class)->pdf($invoice);
    }

    public function payments(Request $request)
    {
        $customer = $this->customer($request);

        $payments = Payment::with('receipt')
            ->where('customer_id', $customer->id)
            ->orderByDesc('id')
            ->paginate(12);

        return view('portal.payments', ['payments' => $payments]);
    }

    public function receiptPdf(Request $request, Receipt $receipt)
    {
        $customer = $this->customer($request);
        $receipt->load('payment');

        abort_unless($receipt->payment && $receipt->payment->customer_id === $customer->id, 404);

        return app(ReceiptController::class)->pdf($receipt);
    }

    public function consumption(Request $request)
    {
        $customer    = $this->customer($request);
        $connections = $customer->connections()->get();
        $current     = $connections->firstWhere('id', (int) $request->query('connection')) ?? $connections->first();

        $readings = $current
            ? MeterReading::where('connection_id', $current->id)->where('status', 'valida')
                ->orderByDesc('reading_date')->orderByDesc('id')->limit(24)->get()
            : collect();

        $chart = $readings->take(12)->reverse()->values();

        return view('portal.consumption', [
            'connections' => $connections,
            'current'     => $current,
            'readings'    => $readings,
            'labels'      => $chart->pluck('billing_period')->all(),
            'values'      => $chart->pluck('consumption')->map(fn ($v) => (float) $v)->all(),
        ]);
    }

    public function notifications(Request $request)
    {
        $customer = $this->customer($request);

        $items = CustomerNotification::where('customer_id', $customer->id)
            ->orderByDesc('id')
            ->paginate(15);

        return view('portal.notifications', ['items' => $items]);
    }

    public function markRead(Request $request)
    {
        $this->ensureWritable($request);
        $customer = $this->customer($request);

        CustomerNotification::where('customer_id', $customer->id)->whereNull('read_at')->update(['read_at' => now()]);

        return back()->with('status', 'Notificações marcadas como lidas.');
    }

    public function complaints(Request $request)
    {
        $customer = $this->customer($request);

        return view('portal.complaints', [
            'items'       => Complaint::where('customer_id', $customer->id)->orderByDesc('id')->paginate(10),
            'connections' => $customer->connections()->get(['id', 'connection_code', 'address']),
            'types'       => Complaint::TYPES,
        ]);
    }

    public function storeComplaint(Request $request)
    {
        $this->ensureWritable($request);
        $customer = $this->customer($request);

        $data = $request->validate([
            'connection_id' => ['nullable', Rule::exists('water_connections', 'id')->where('customer_id', $customer->id)],
            'type'          => ['required', Rule::in(array_keys(Complaint::TYPES))],
            'description'   => ['required', 'string', 'max:3000'],
            'attachment'    => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:4096'],
        ], [
            'description.required' => 'Descreva o seu problema.',
            'attachment.mimes'     => 'O anexo deve ser uma imagem (JPG ou PNG) ou um PDF.',
            'attachment.max'       => 'O anexo não pode ter mais de 4 MB.',
        ]);

        $complaint = Complaint::create([
            'protocol'        => 'TMP-' . bin2hex(random_bytes(8)),
            'customer_id'     => $customer->id,
            'connection_id'   => $data['connection_id'] ?? null,
            'type'            => $data['type'],
            'description'     => $data['description'],
            'status'          => 'aberta',
            'source'          => 'portal',
            'created_by'      => $request->user()->id,
            'attachment_path' => $request->file('attachment')?->store('complaints', 'public'),
        ]);

        $complaint->update(['protocol' => 'REC-' . now()->format('Y') . '-' . str_pad((string) $complaint->id, 6, '0', STR_PAD_LEFT)]);

        AuditService::log('reclamacao.criada_portal', $complaint, [], $complaint->only(['protocol', 'customer_id', 'type']));

        return redirect()->route('portal.complaints')->with('status', "Reclamação registada com o protocolo {$complaint->protocol}. Vai poder acompanhá-la aqui.");
    }

    /**
     * O consumidor cujos dados se mostram: o da conta ligada ou, para o pessoal da
     * entidade, o escolhido na pré-visualização.
     */
    private function customer(Request $request): Customer
    {
        $user = $request->user();

        if ($user->customer_id) {
            return Customer::findOrFail($user->customer_id);
        }

        $preview = $request->session()->get('portal_preview');

        if ($preview && $user->can('customers.view')) {
            return Customer::findOrFail($preview);
        }

        abort(403, $user->can('customers.view')
            ? 'O portal é a área dos consumidores. Para ver como aparece, abra a ficha de um consumidor e use «Ver portal».'
            : 'A sua conta ainda não está ligada a um consumidor. Contacte a entidade.');
    }

    /** Na pré-visualização só se lê: nada se grava em nome do consumidor. */
    private function ensureWritable(Request $request): void
    {
        abort_if(
            $request->session()->has('portal_preview') && ! $request->user()->customer_id,
            403,
            'A pré-visualização do portal é só de leitura.'
        );
    }

    public function preview(Request $request, Customer $customer)
    {
        $request->session()->put('portal_preview', $customer->id);
        $request->session()->put('portal_preview_name', $customer->full_name);

        return redirect()->route('portal.home');
    }

    public function exitPreview(Request $request)
    {
        $id = $request->session()->pull('portal_preview');
        $request->session()->forget('portal_preview_name');

        return $id && Customer::whereKey($id)->exists()
            ? redirect()->route('customers.show', $id)
            : redirect()->route('dashboard');
    }

    private function ownInvoice(Request $request, Invoice $invoice): void
    {
        abort_unless($invoice->customer_id === $this->customer($request)->id, 404);
    }
}
