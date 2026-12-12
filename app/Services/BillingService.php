<?php

namespace App\Services;

use App\Exceptions\BillingException;
use App\Models\Invoice;
use App\Models\MeterReading;
use App\Models\Penalty;
use App\Models\Setting;
use App\Models\User;
use App\Models\WaterConnection;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class BillingService
{
    public function __construct(private TariffService $tariffs)
    {
    }

    /** Leituras válidas do período que ainda não têm factura. */
    public function readyReadings(string $period): Builder
    {
        return MeterReading::where('status', 'valida')
            ->where('billing_period', $period)
            ->whereNotIn('id', Invoice::where('status', '!=', 'anulada')->whereNotNull('reading_id')->select('reading_id'));
    }

    /**
     * Emite a factura de uma leitura.
     *
     * @param  array<string, mixed>  $extras  discount, discount_reason, extra_fee, extra_fee_description, issue_date
     */
    public function generateForReading(MeterReading $reading, ?User $by = null, array $extras = []): Invoice
    {
        return DB::transaction(function () use ($reading, $by, $extras) {
            $reading = MeterReading::lockForUpdate()->findOrFail($reading->id);

            if ($reading->status !== 'valida') {
                throw new BillingException('A leitura foi anulada e não pode ser facturada.');
            }

            if (Invoice::where('reading_id', $reading->id)->where('status', '!=', 'anulada')->exists()) {
                throw new BillingException('Esta leitura já foi facturada.');
            }

            $connection = WaterConnection::with('customer')->findOrFail($reading->connection_id);
            $customer   = $connection->customer;

            if (! $customer) {
                throw new BillingException("A ligação {$connection->connection_code} não tem consumidor associado.");
            }

            $tariff = $this->tariffs->forConnection($connection, $reading->reading_date);

            if (! $tariff) {
                throw new BillingException(
                    "Não existe tarifa activa para ligações do tipo {$connection->connection_type} em "
                    . $reading->reading_date->format('d/m/Y') . '.'
                );
            }

            $calc  = $this->tariffs->calculate($tariff, (float) $reading->consumption);
            $items = $calc['lines'];
            $fees  = $calc['service_fee'];

            $extraFee = round((float) ($extras['extra_fee'] ?? 0), 2);
            if ($extraFee > 0) {
                $fees   += $extraFee;
                $items[] = $this->item('taxa', ($extras['extra_fee_description'] ?? '') ?: 'Outra taxa', 1, $extraFee, $extraFee);
            }

            // Multas e taxas pendentes do consumidor entram nesta factura.
            $pending      = Penalty::where('customer_id', $customer->id)->where('status', 'pendente')->lockForUpdate()->get();
            $penaltyTotal = round((float) $pending->sum('amount'), 2);
            foreach ($pending as $p) {
                $items[] = $this->item('multa', $p->description, 1, (float) $p->amount, (float) $p->amount);
            }

            $gross    = round($calc['consumption_value'] + $calc['fixed_fee'] + $fees + $penaltyTotal, 2);
            $discount = round((float) ($extras['discount'] ?? 0), 2);

            if ($discount > $gross) {
                throw new BillingException('O desconto não pode ser superior ao total da factura (' . number_format($gross, 2, ',', ' ') . ' MT).');
            }

            $discountReason = trim((string) ($extras['discount_reason'] ?? ''));
            if ($discount > 0) {
                $items[] = $this->item('desconto', 'Desconto' . ($discountReason !== '' ? ': ' . $discountReason : ''), 1, -$discount, -$discount);
            }

            $total = round($gross - $discount, 2);
            $issue = Carbon::parse($extras['issue_date'] ?? today())->startOfDay();
            $due   = $issue->copy()->addDays((int) Setting::get('billing.due_days', 15));

            $invoice = new Invoice([
                'invoice_number'  => 'TMP-' . Str::random(20),
                'customer_id'     => $customer->id,
                'connection_id'   => $connection->id,
                'reading_id'      => $reading->id,
                'tariff_id'       => $tariff->id,
                'billing_period'  => $reading->billing_period,
                'issue_date'      => $issue->toDateString(),
                'due_date'        => $due->toDateString(),
                'consumption'     => $reading->consumption,
                'subtotal'        => $calc['consumption_value'],
                'fixed_fee'       => $calc['fixed_fee'],
                'fees'            => round($fees, 2),
                'penalties'       => $penaltyTotal,
                'discount'        => $discount,
                'discount_reason' => $discountReason !== '' ? $discountReason : null,
                'total_amount'    => $total,
                'paid_amount'     => 0,
                'balance'         => $total,
                'status'          => $total <= 0 ? 'paga' : 'pendente',
                'created_by'      => $by?->id,
            ]);
            $invoice->save();

            $invoice->invoice_number = 'FT-' . $issue->format('Y') . '-' . str_pad((string) $invoice->id, 6, '0', STR_PAD_LEFT);
            $invoice->save();

            $invoice->items()->createMany($items);

            if ($pending->isNotEmpty()) {
                Penalty::whereIn('id', $pending->pluck('id'))->update(['status' => 'facturada', 'applied_invoice_id' => $invoice->id]);
            }

            AuditService::log('factura.emitida', $invoice, [], $invoice->only([
                'invoice_number', 'customer_id', 'billing_period', 'consumption', 'total_amount', 'due_date',
            ]));

            NotificationService::notify(
                $customer->id,
                'factura_emitida',
                'Nova factura ' . $invoice->invoice_number,
                'A sua factura de ' . number_format($total, 2, ',', ' ') . ' MT, referente a ' . $reading->billing_period
                    . ', vence em ' . $due->format('d/m/Y') . '.',
                ['invoice_id' => $invoice->id]
            );

            // Pagamentos feitos antecipadamente abatem à factura nova.
            if (class_exists(\App\Services\PaymentService::class)) {
                app(\App\Services\PaymentService::class)->applyAdvance($customer);
            }

            return $invoice->fresh();
        });
    }

    /** Factura em lote todas as leituras prontas de um período. */
    public function generateBatch(string $period, ?User $by = null): array
    {
        $created = 0;
        $skipped = [];

        foreach ($this->readyReadings($period)->with('connection')->orderBy('id')->get() as $reading) {
            try {
                $this->generateForReading($reading, $by);
                $created++;
            } catch (BillingException $e) {
                $skipped[] = ($reading->connection?->connection_code ?? ('leitura ' . $reading->id)) . ': ' . $e->getMessage();
            }
        }

        return ['created' => $created, 'skipped' => $skipped];
    }

    /** Anula uma factura. As facturas nunca se apagam nem se alteram em silêncio. */
    public function cancel(Invoice $invoice, User $by, string $reason): void
    {
        DB::transaction(function () use ($invoice, $by, $reason) {
            $invoice = Invoice::lockForUpdate()->findOrFail($invoice->id);

            if ($invoice->status === 'anulada') {
                throw new BillingException('Esta factura já está anulada.');
            }

            if ((float) $invoice->paid_amount > 0) {
                throw new BillingException('Esta factura tem pagamentos associados. Estorne-os antes de a anular.');
            }

            $old = $invoice->only(['status', 'balance']);

            $invoice->update([
                'status'        => 'anulada',
                'balance'       => 0,
                'cancelled_at'  => now(),
                'cancelled_by'  => $by->id,
                'cancel_reason' => $reason,
            ]);

            // As multas que esta factura trouxe voltam a ficar pendentes; as que ela originou deixam de valer.
            Penalty::where('applied_invoice_id', $invoice->id)->update(['status' => 'pendente', 'applied_invoice_id' => null]);
            Penalty::where('invoice_id', $invoice->id)->where('status', 'pendente')->update(['status' => 'cancelada']);

            AuditService::log('factura.anulada', $invoice, $old, ['status' => 'anulada', 'motivo' => $reason]);
        });
    }

    private function item(string $type, string $description, float $qty, float $unit, float $amount): array
    {
        return ['type' => $type, 'description' => $description, 'quantity' => $qty, 'unit_price' => $unit, 'amount' => $amount];
    }
}
