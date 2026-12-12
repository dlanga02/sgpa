<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class DashboardController extends Controller
{
    public function __invoke(Request $request)
    {
        if (! $request->user()->can('dashboard.view')) {
            if (\Illuminate\Support\Facades\Route::has('portal.home') && $request->user()->can('portal.access')) {
                return redirect()->route('portal.home');
            }

            return view('dashboard.limited');
        }

        $start = now()->startOfMonth();
        $end   = now()->endOfMonth();
        $open  = ['pendente', 'parcial', 'vencida'];
        $valid = fn ($q) => $q->whereNotIn('status', ['estornado', 'anulado']);

        $stats = [
            'customers'        => $this->safe(fn () => DB::table('customers')->count()),
            'customers_active' => $this->safe(fn () => DB::table('customers')->where('status', 'activo')->count()),
            'connections'      => $this->safe(fn () => DB::table('water_connections')->count()),
            'invoices_month'   => $this->safe(fn () => DB::table('invoices')->whereBetween('issue_date', [$start, $end])->count()),
            'billed_month'     => $this->safe(fn () => (float) DB::table('invoices')->whereBetween('issue_date', [$start, $end])->where('status', '!=', 'anulada')->sum('total_amount')),
            'received_month'   => $this->safe(fn () => (float) $valid(DB::table('payments')->whereBetween('payment_date', [$start, $end]))->sum('amount')),
            'debt_total'       => $this->safe(fn () => (float) DB::table('invoices')->whereIn('status', $open)->sum('balance')),
            'debtors'          => $this->safe(fn () => DB::table('invoices')->whereIn('status', $open)->where('balance', '>', 0)->distinct()->count('customer_id')),
            'readings_month'   => $this->safe(fn () => DB::table('meter_readings')->where('status', 'valida')->whereBetween('reading_date', [$start, $end])->count()),
            'readings_pending' => $this->safe(fn () => \App\Models\WaterConnection::where('status', 'activa')->whereHas('activeMeter')
                ->whereDoesntHave('readings', fn ($q) => $q->where('billing_period', now()->format('Y-m'))->where('status', 'valida'))->count()),
            'readings_abnormal' => $this->safe(fn () => DB::table('meter_readings')->where('status', 'valida')->where('is_abnormal', 1)->whereBetween('reading_date', [$start, $end])->count()),
            'invoices_overdue' => $this->safe(fn () => DB::table('invoices')->where('status', 'vencida')->where('balance', '>', 0)->count()),
            'cuts_pending'     => $this->safe(fn () => DB::table('disconnections')->where('status', 'ordenado')->count()),
            'connections_cut'  => $this->safe(fn () => DB::table('water_connections')->where('status', 'cortada')->count()),
            'complaints_open'  => $this->safe(fn () => DB::table('complaints')->whereIn('status', ['aberta', 'em_analise'])->count()),
        ];

        $labels = [];
        $values = [];
        for ($i = 5; $i >= 0; $i--) {
            $m = now()->subMonths($i);
            $labels[] = ucfirst($m->translatedFormat('M/y'));
            $values[] = $this->safe(fn () => (float) $valid(DB::table('payments')
                ->whereBetween('payment_date', [$m->copy()->startOfMonth(), $m->copy()->endOfMonth()]))
                ->sum('amount'));
        }

        $latestInvoices = $this->safe(fn () => DB::table('invoices')
            ->join('customers', 'customers.id', '=', 'invoices.customer_id')
            ->select('invoices.invoice_number', 'customers.full_name', 'invoices.total_amount', 'invoices.status', 'invoices.issue_date')
            ->orderByDesc('invoices.id')->limit(5)->get(), collect());

        $latestPayments = $this->safe(fn () => DB::table('payments')
            ->join('customers', 'customers.id', '=', 'payments.customer_id')
            ->select('payments.payment_number', 'customers.full_name', 'payments.amount', 'payments.payment_method', 'payments.payment_date')
            ->orderByDesc('payments.id')->limit(5)->get(), collect());

        return view('dashboard.index', [
            'stats'          => $stats,
            'chart'          => ['labels' => $labels, 'values' => $values],
            'latestInvoices' => $latestInvoices,
            'latestPayments' => $latestPayments,
        ]);
    }

    /** Evita que um módulo ainda por completar derrube o painel inteiro. */
    private function safe(callable $fn, mixed $default = 0): mixed
    {
        try {
            return $fn();
        } catch (\Throwable $e) {
            Log::warning('Painel: indicador indisponível — ' . $e->getMessage());

            return $default;
        }
    }
}
