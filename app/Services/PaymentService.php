<?php

namespace App\Services;

use App\Exceptions\PaymentException;
use App\Models\CashSession;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\PaymentAllocation;
use App\Models\Receipt;
use App\Models\Setting;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PaymentService
{
    /**
     * Regista um pagamento, distribui-o pelas facturas e emite o recibo.
     * Se a mesma chave (idempotency_key) chegar duas vezes, devolve o pagamento já registado.
     *
     * @param  int[]|null  $invoiceIds  facturas escolhidas; sem escolha, paga as mais antigas primeiro
     */
    public function register(
        Customer $customer,
        float $amount,
        string $method,
        ?string $reference,
        ?array $invoiceIds,
        User $by,
        ?string $notes = null,
        ?string $idempotencyKey = null
    ): Payment {
        return DB::transaction(function () use ($customer, $amount, $method, $reference, $invoiceIds, $by, $notes, $idempotencyKey) {
            if ($idempotencyKey && ($existing = Payment::where('idempotency_key', $idempotencyKey)->first())) {
                return $existing;
            }

            $amount    = round($amount, 2);
            $reference = $reference !== null && trim($reference) !== '' ? trim($reference) : null;

            if ($amount <= 0) {
                throw new PaymentException('O valor do pagamento deve ser maior que zero.');
            }

            if (! in_array($method, Payment::methods(), true)) {
                throw new PaymentException('Método de pagamento inválido.');
            }

            if (! Payment::isCash($method) && $reference === null) {
                throw new PaymentException("Indique a referência da transacção para pagamentos por {$method}.");
            }

            if ($reference !== null && ($dup = Payment::where('transaction_reference', $reference)->first())) {
                throw new PaymentException("A referência {$reference} já foi usada no pagamento {$dup->payment_number}. Transacção duplicada bloqueada.");
            }

            $session = CashSession::where('user_id', $by->id)->where('status', 'aberta')->first();

            if (! $session && (int) Setting::get('cash.require_open_session', 0) === 1) {
                throw new PaymentException('Abra a caixa antes de registar pagamentos.');
            }

            $query = Invoice::where('customer_id', $customer->id)->open()
                ->orderBy('due_date')->orderBy('id')->lockForUpdate();

            if ($invoiceIds) {
                $query->whereIn('id', $invoiceIds);
            }

            $invoices = $query->get();

            if ($invoiceIds && $invoices->count() !== count(array_unique($invoiceIds))) {
                throw new PaymentException('Alguma das facturas escolhidas já não está por pagar. Actualize a página e tente de novo.');
            }

            $payment = Payment::create([
                'payment_number'        => 'TMP-' . Str::random(20),
                'customer_id'           => $customer->id,
                'amount'                => $amount,
                'unallocated_amount'    => $amount,
                'payment_method'        => $method,
                'transaction_reference' => $reference,
                'idempotency_key'       => $idempotencyKey,
                'payment_date'          => now(),
                'received_by'           => $by->id,
                'cash_session_id'       => $session?->id,
                'status'                => 'confirmado',
                'notes'                 => $notes,
            ]);

            $payment->payment_number = 'PG-' . now()->format('Y') . '-' . str_pad((string) $payment->id, 6, '0', STR_PAD_LEFT);
            $payment->save();

            $remaining = $this->allocate($payment, $amount, $invoices);

            $payment->update(['unallocated_amount' => $remaining]);

            $receipt = Receipt::create([
                'receipt_number' => 'TMP-' . Str::random(20),
                'payment_id'     => $payment->id,
                'issued_at'      => now(),
                'issued_by'      => $by->id,
            ]);
            $receipt->update(['receipt_number' => 'RC-' . now()->format('Y') . '-' . str_pad((string) $receipt->id, 6, '0', STR_PAD_LEFT)]);

            AuditService::log('pagamento.registado', $payment, [], $payment->only([
                'payment_number', 'customer_id', 'amount', 'payment_method', 'transaction_reference', 'unallocated_amount',
            ]) + ['recibo' => $receipt->receipt_number]);

            NotificationService::notify(
                $customer->id,
                'pagamento_recebido',
                'Pagamento recebido ' . $payment->payment_number,
                'Recebemos ' . number_format($amount, 2, ',', ' ') . ' MT. Recibo ' . $receipt->receipt_number . '.',
                ['payment_id' => $payment->id]
            );

            // fresh() devolve um modelo novo; marca-o como acabado de criar para o controller o distinguir de um duplicado.
            $fresh = $payment->fresh(['receipt']);
            $fresh->wasRecentlyCreated = true;

            return $fresh;
        });
    }

    /**
     * Aplica pagamentos antecipados (valor ainda por distribuir) às facturas por pagar.
     * Chamado quando se emite uma factura nova.
     */
    public function applyAdvance(Customer $customer): float
    {
        return DB::transaction(function () use ($customer) {
            $payments = Payment::where('customer_id', $customer->id)
                ->where('status', 'confirmado')
                ->where('unallocated_amount', '>', 0)
                ->orderBy('id')->lockForUpdate()->get();

            if ($payments->isEmpty()) {
                return 0.0;
            }

            $invoices = Invoice::where('customer_id', $customer->id)->open()
                ->orderBy('due_date')->orderBy('id')->lockForUpdate()->get();

            $applied = 0.0;

            foreach ($payments as $payment) {
                if ($invoices->every(fn ($i) => (float) $i->balance <= 0)) {
                    break;
                }

                $before = (float) $payment->unallocated_amount;
                $left   = $this->allocate($payment, $before, $invoices);
                $payment->update(['unallocated_amount' => $left]);
                $applied += $before - $left;
            }

            if ($applied > 0) {
                AuditService::log('pagamento.antecipado_aplicado', $customer, [], ['valor' => round($applied, 2)]);
            }

            return round($applied, 2);
        });
    }

    /** Estorna um pagamento: repõe o saldo das facturas e mantém todo o histórico. */
    public function reverse(Payment $payment, User $by, string $reason): void
    {
        DB::transaction(function () use ($payment, $by, $reason) {
            $payment = Payment::lockForUpdate()->findOrFail($payment->id);

            if ($payment->status !== 'confirmado') {
                throw new PaymentException('Este pagamento já foi estornado.');
            }

            foreach ($payment->allocations()->get() as $allocation) {
                $invoice = Invoice::lockForUpdate()->find($allocation->invoice_id);

                if ($invoice && $invoice->status !== 'anulada') {
                    $invoice->paid_amount = max(0, round((float) $invoice->paid_amount - (float) $allocation->amount_allocated, 2));
                    $invoice->refreshStatus();
                    $invoice->save();
                }
            }

            $payment->update([
                'status'             => 'estornado',
                'unallocated_amount' => 0,
                'reversed_by'        => $by->id,
                'reversed_at'        => now(),
                'reversal_reason'    => $reason,
            ]);

            AuditService::log('pagamento.estornado', $payment, ['status' => 'confirmado'], [
                'status' => 'estornado', 'motivo' => $reason, 'valor' => $payment->amount,
            ]);

            NotificationService::notify(
                $payment->customer_id,
                'pagamento_estornado',
                'Pagamento estornado ' . $payment->payment_number,
                'O pagamento de ' . number_format((float) $payment->amount, 2, ',', ' ') . ' MT foi estornado.',
                ['payment_id' => $payment->id]
            );
        });
    }

    /**
     * Distribui um valor pelas facturas, da mais antiga para a mais recente.
     *
     * @param  \Illuminate\Support\Collection<int, Invoice>  $invoices
     * @return float  o que sobrou (pagamento antecipado)
     */
    private function allocate(Payment $payment, float $amount, $invoices): float
    {
        $remaining = round($amount, 2);

        foreach ($invoices as $invoice) {
            if ($remaining <= 0) {
                break;
            }

            $due = round((float) $invoice->balance, 2);
            if ($due <= 0) {
                continue;
            }

            $part = min($remaining, $due);

            PaymentAllocation::create([
                'payment_id'       => $payment->id,
                'invoice_id'       => $invoice->id,
                'amount_allocated' => $part,
            ]);

            $invoice->paid_amount = round((float) $invoice->paid_amount + $part, 2);
            $invoice->refreshStatus();
            $invoice->save();

            $remaining = round($remaining - $part, 2);
        }

        return $remaining;
    }
}
