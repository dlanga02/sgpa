<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Penalty;
use App\Services\DebtService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DebtController extends Controller
{
    public function index(Request $request, DebtService $debts)
    {
        $summary = $debts->summary();

        $rows = Invoice::open()
            ->select(
                'customer_id',
                DB::raw('SUM(balance) as total'),
                DB::raw('COUNT(*) as invoices_count'),
                DB::raw('MIN(due_date) as oldest_due'),
                DB::raw("SUM(CASE WHEN status = 'vencida' THEN balance ELSE 0 END) as overdue_total")
            )
            ->when($request->boolean('overdue'), fn ($q) => $q->where('status', 'vencida'))
            ->when($request->filled('q'), fn ($q) => $q->whereHas('customer', fn ($c) => $c->search($request->q)))
            ->groupBy('customer_id')
            ->orderByDesc('total')
            ->with('customer:id,customer_code,full_name,phone,neighborhood')
            ->paginate(15)
            ->withQueryString();

        return view('debts.index', ['summary' => $summary, 'rows' => $rows]);
    }

    public function show(Customer $customer, DebtService $debts)
    {
        Invoice::markOverdue();

        $invoices  = Invoice::where('customer_id', $customer->id)->open()->orderBy('due_date')->get();
        $penalties = Penalty::where('customer_id', $customer->id)->where('status', 'pendente')->orderBy('id')->get();

        return view('debts.show', [
            'customer'    => $customer,
            'invoices'    => $invoices,
            'penalties'   => $penalties,
            'connections' => $customer->connections()->with('activeMeter')->get(),
            'total'       => round((float) $invoices->sum('balance'), 2),
            'overdue'     => $debts->overdueFor($customer->id),
        ]);
    }

    public function process(Request $request, DebtService $debts)
    {
        $r = $debts->processOverdue($request->user());

        return back()->with('status', "Actualizado: {$r['marked']} facturas passaram a vencidas e foram criadas {$r['penalties']} multas ("
            . number_format($r['total'], 2, ',', ' ') . ' MT).');
    }
}
