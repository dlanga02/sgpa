<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\Receipt;
use App\Models\Setting;
use Illuminate\Http\Request;

class ReceiptController extends Controller
{
    public function index(Request $request)
    {
        $receipts = Receipt::with(['payment.customer:id,customer_code,full_name'])
            ->when($request->filled('q'), function ($q) use ($request) {
                $q->where(function ($w) use ($request) {
                    $w->where('receipt_number', 'like', '%' . $request->q . '%')
                        ->orWhereHas('payment', fn ($p) => $p->where('payment_number', 'like', '%' . $request->q . '%')
                            ->orWhereHas('customer', fn ($c) => $c->search($request->q)));
                });
            })
            ->when($request->filled('from'), fn ($q) => $q->whereDate('issued_at', '>=', $request->from))
            ->when($request->filled('to'), fn ($q) => $q->whereDate('issued_at', '<=', $request->to))
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('receipts.index', ['receipts' => $receipts]);
    }

    /** Recibo em PDF (também serve para reimpressão). Sem o pacote DomPDF, abre a versão para imprimir. */
    public function pdf(Receipt $receipt)
    {
        $receipt->load(['payment.customer', 'payment.receiver', 'payment.allocations.invoice', 'issuer']);

        $data = [
            'receipt'  => $receipt,
            'payment'  => $receipt->payment,
            'balance'  => (float) Invoice::where('customer_id', $receipt->payment->customer_id)->open()->sum('balance'),
            'org'      => [
                'name'    => Setting::get('org.name'),
                'nuit'    => Setting::get('org.nuit'),
                'address' => Setting::get('org.address'),
                'phone'   => Setting::get('org.phone'),
                'email'   => Setting::get('org.email'),
            ],
        ];

        if (class_exists(\Barryvdh\DomPDF\Facade\Pdf::class)) {
            return \Barryvdh\DomPDF\Facade\Pdf::loadView('receipts.pdf', $data)
                ->setPaper('a5', 'landscape')
                ->stream($receipt->receipt_number . '.pdf');
        }

        return response()->view('receipts.pdf', $data);
    }
}
