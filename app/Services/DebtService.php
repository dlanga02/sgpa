<?php

namespace App\Services;

use App\Models\Invoice;
use App\Models\Penalty;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class DebtService
{
    /** Totais gerais de dívida. */
    public function summary(): array
    {
        Invoice::markOverdue();

        $open = fn () => Invoice::open();

        return [
            'total'   => round((float) $open()->sum('balance'), 2),
            'overdue' => round((float) $open()->where('status', 'vencida')->sum('balance'), 2),
            'debtors' => (int) $open()->distinct()->count('customer_id'),
        ];
    }

    /** Dívida vencida de um consumidor. */
    public function overdueFor(int $customerId): float
    {
        Invoice::markOverdue();

        return round((float) Invoice::where('customer_id', $customerId)->open()->where('status', 'vencida')->sum('balance'), 2);
    }

    /**
     * Marca facturas vencidas e cria a multa por atraso, uma única vez por factura.
     * A multa é uma percentagem do saldo em dívida e entra na factura seguinte do consumidor.
     *
     * @return array{marked: int, penalties: int, total: float}
     */
    public function processOverdue(?User $by = null): array
    {
        $marked  = Invoice::markOverdue();
        $percent = (float) Setting::get('billing.penalty_percent', 5);
        $grace   = (int) Setting::get('billing.grace_days', 0);
        $count   = 0;
        $total   = 0.0;

        if ($percent > 0) {
            $invoices = Invoice::where('status', 'vencida')
                ->where('balance', '>', 0)
                ->whereDate('due_date', '<', today()->subDays($grace))
                ->whereNotIn('id', Penalty::where('type', 'multa')->whereNotNull('invoice_id')->where('status', '!=', 'cancelada')->select('invoice_id'))
                ->get();

            foreach ($invoices as $invoice) {
                $amount = round((float) $invoice->balance * $percent / 100, 2);

                if ($amount <= 0) {
                    continue;
                }

                DB::transaction(function () use ($invoice, $amount, $percent, $by, &$count, &$total) {
                    $penalty = Penalty::create([
                        'customer_id' => $invoice->customer_id,
                        'invoice_id'  => $invoice->id,
                        'type'        => 'multa',
                        'description' => 'Multa por atraso da factura ' . $invoice->invoice_number . ' (' . rtrim(rtrim(number_format($percent, 2, ',', ''), '0'), ',') . '%)',
                        'amount'      => $amount,
                        'status'      => 'pendente',
                        'created_by'  => $by?->id,
                    ]);

                    AuditService::log('multa.criada', $penalty, [], $penalty->only(['customer_id', 'invoice_id', 'amount']));

                    NotificationService::notify(
                        $invoice->customer_id,
                        'factura_vencida',
                        'Factura vencida ' . $invoice->invoice_number,
                        'A factura venceu em ' . $invoice->due_date->format('d/m/Y') . ' e tem ' . number_format((float) $invoice->balance, 2, ',', ' ')
                            . ' MT por pagar. Foi aplicada uma multa de ' . number_format($amount, 2, ',', ' ') . ' MT, que seguirá na próxima factura.',
                        ['invoice_id' => $invoice->id]
                    );

                    $count++;
                    $total += $amount;
                });
            }
        }

        return ['marked' => $marked, 'penalties' => $count, 'total' => round($total, 2)];
    }
}
