<?php

namespace App\Http\Controllers;

use App\Exceptions\BillingException;
use App\Models\Invoice;
use App\Models\MeterReading;
use App\Models\Setting;
use App\Services\BillingService;
use Illuminate\Http\Request;

class InvoiceController extends Controller
{
    public function index(Request $request)
    {
        Invoice::markOverdue();

        $query = Invoice::with('customer:id,customer_code,full_name')
            ->when($request->filled('q'), function ($q) use ($request) {
                $q->where(function ($w) use ($request) {
                    $w->where('invoice_number', 'like', '%' . $request->q . '%')
                        ->orWhereHas('customer', fn ($c) => $c->search($request->q));
                });
            })
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->when($request->filled('period'), fn ($q) => $q->where('billing_period', $request->period));

        $totals = [
            'count'   => (clone $query)->count(),
            'total'   => (float) (clone $query)->where('status', '!=', 'anulada')->sum('total_amount'),
            'balance' => (float) (clone $query)->where('status', '!=', 'anulada')->sum('balance'),
        ];

        return view('invoices.index', [
            'invoices' => $query->orderByDesc('id')->paginate(15)->withQueryString(),
            'totals'   => $totals,
            'statuses' => Invoice::STATUSES,
        ]);
    }

    public function show(Invoice $invoice)
    {
        Invoice::markOverdue();
        $invoice->refresh()->load(['customer', 'connection', 'reading.meter', 'items', 'creator', 'allocations.payment.receipt']);

        return view('invoices.show', ['invoice' => $invoice]);
    }

    /** PDF da factura (também serve para reimpressão). Sem o pacote DomPDF, abre a versão para imprimir. */
    public function pdf(Invoice $invoice)
    {
        $invoice->load(['customer', 'connection', 'reading.meter', 'items']);

        $data = [
            'invoice' => $invoice,
            'org'     => [
                'name'    => Setting::get('org.name'),
                'nuit'    => Setting::get('org.nuit'),
                'address' => Setting::get('org.address'),
                'phone'   => Setting::get('org.phone'),
                'email'   => Setting::get('org.email'),
            ],
        ];

        if (class_exists(\Barryvdh\DomPDF\Facade\Pdf::class)) {
            return \Barryvdh\DomPDF\Facade\Pdf::loadView('invoices.pdf', $data)
                ->setPaper('a4')
                ->stream($invoice->invoice_number . '.pdf');
        }

        return response()->view('invoices.pdf', $data);
    }

    public function batch(Request $request, BillingService $billing)
    {
        $period = $request->input('period', now()->format('Y-m'));
        $ready  = $billing->readyReadings($period);

        return view('invoices.batch', [
            'period' => $period,
            'count'  => (clone $ready)->count(),
            'sample' => (clone $ready)->with('connection.customer:id,full_name')->orderBy('id')->limit(10)->get(),
        ]);
    }

    public function runBatch(Request $request, BillingService $billing)
    {
        $data = $request->validate(
            ['period' => ['required', 'regex:/^\d{4}-(0[1-9]|1[0-2])$/']],
            ['period.regex' => 'Indique o período no formato mês/ano.']
        );

        $result = $billing->generateBatch($data['period'], $request->user());

        $redirect = redirect()->route('invoices.batch', ['period' => $data['period']])
            ->with('status', $result['created'] . ' ' . ($result['created'] === 1 ? 'factura emitida' : 'facturas emitidas') . ' para ' . $data['period'] . '.');

        if ($result['skipped']) {
            $redirect->with('error', count($result['skipped']) . ' leituras ficaram por facturar: ' . implode(' | ', array_slice($result['skipped'], 0, 5)));
        }

        return $redirect;
    }

    public function storeFromReading(Request $request, MeterReading $reading, BillingService $billing)
    {
        $data = $request->validate([
            'discount'              => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'discount_reason'       => ['nullable', 'string', 'max:150'],
            'extra_fee'             => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'extra_fee_description' => ['nullable', 'string', 'max:150'],
        ], ['numeric' => 'Indique um valor válido.']);

        if ((float) ($data['discount'] ?? 0) > 0 && trim((string) ($data['discount_reason'] ?? '')) === '') {
            return back()->withInput()->with('error', 'Indique o motivo do desconto.');
        }

        if ((float) ($data['extra_fee'] ?? 0) > 0 && trim((string) ($data['extra_fee_description'] ?? '')) === '') {
            return back()->withInput()->with('error', 'Indique a descrição da taxa adicional.');
        }

        try {
            $invoice = $billing->generateForReading($reading, $request->user(), $data);
        } catch (BillingException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('invoices.show', $invoice)->with('status', "Factura {$invoice->invoice_number} emitida.");
    }

    public function cancel(Request $request, Invoice $invoice, BillingService $billing)
    {
        $data = $request->validate(
            ['cancel_reason' => ['required', 'string', 'max:255']],
            ['cancel_reason.required' => 'Indique o motivo da anulação.']
        );

        try {
            $billing->cancel($invoice, $request->user(), $data['cancel_reason']);
        } catch (BillingException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('status', 'Factura anulada. O registo fica guardado no histórico.');
    }
}
