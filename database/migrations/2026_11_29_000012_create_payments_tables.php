<?php

use App\Support\SchemaHelper;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;

return new class extends Migration
{
    public function up(): void
    {
        SchemaHelper::ensure('cash_sessions', [
            'user_id'         => fn (Blueprint $t) => $t->unsignedBigInteger('user_id')->index(),
            'opened_at'       => fn (Blueprint $t) => $t->timestamp('opened_at')->nullable(),
            'opening_balance' => fn (Blueprint $t) => $t->decimal('opening_balance', 14, 2)->default(0),
            'closed_at'       => fn (Blueprint $t) => $t->timestamp('closed_at')->nullable(),
            'total_collected' => fn (Blueprint $t) => $t->decimal('total_collected', 14, 2)->nullable(),
            'total_reversed'  => fn (Blueprint $t) => $t->decimal('total_reversed', 14, 2)->nullable(),
            'expected_cash'   => fn (Blueprint $t) => $t->decimal('expected_cash', 14, 2)->nullable(),
            'counted_cash'    => fn (Blueprint $t) => $t->decimal('counted_cash', 14, 2)->nullable(),
            'difference'      => fn (Blueprint $t) => $t->decimal('difference', 14, 2)->nullable(),
            'status'          => fn (Blueprint $t) => $t->string('status', 20)->default('aberta')->index(),
            'notes'           => fn (Blueprint $t) => $t->text('notes')->nullable(),
        ]);

        SchemaHelper::ensure('payments', [
            'payment_number'        => fn (Blueprint $t) => $t->string('payment_number', 40)->unique(),
            'customer_id'           => fn (Blueprint $t) => $t->unsignedBigInteger('customer_id')->index(),
            'amount'                => fn (Blueprint $t) => $t->decimal('amount', 14, 2)->default(0),
            'unallocated_amount'    => fn (Blueprint $t) => $t->decimal('unallocated_amount', 14, 2)->default(0),
            'payment_method'        => fn (Blueprint $t) => $t->string('payment_method', 50),
            'transaction_reference' => fn (Blueprint $t) => $t->string('transaction_reference', 100)->nullable()->unique(),
            'idempotency_key'       => fn (Blueprint $t) => $t->string('idempotency_key', 64)->nullable()->unique(),
            'payment_date'          => fn (Blueprint $t) => $t->dateTime('payment_date')->nullable()->index(),
            'received_by'           => fn (Blueprint $t) => $t->unsignedBigInteger('received_by')->nullable(),
            'cash_session_id'       => fn (Blueprint $t) => $t->unsignedBigInteger('cash_session_id')->nullable()->index(),
            'status'                => fn (Blueprint $t) => $t->string('status', 20)->default('confirmado')->index(),
            'notes'                 => fn (Blueprint $t) => $t->text('notes')->nullable(),
            'reversed_by'           => fn (Blueprint $t) => $t->unsignedBigInteger('reversed_by')->nullable(),
            'reversed_at'           => fn (Blueprint $t) => $t->timestamp('reversed_at')->nullable(),
            'reversal_reason'       => fn (Blueprint $t) => $t->string('reversal_reason')->nullable(),
        ]);

        SchemaHelper::ensure('payment_allocations', [
            'payment_id'       => fn (Blueprint $t) => $t->unsignedBigInteger('payment_id')->index(),
            'invoice_id'       => fn (Blueprint $t) => $t->unsignedBigInteger('invoice_id')->index(),
            'amount_allocated' => fn (Blueprint $t) => $t->decimal('amount_allocated', 14, 2)->default(0),
        ]);

        SchemaHelper::ensure('receipts', [
            'receipt_number' => fn (Blueprint $t) => $t->string('receipt_number', 40)->unique(),
            'payment_id'     => fn (Blueprint $t) => $t->unsignedBigInteger('payment_id')->index(),
            'issued_at'      => fn (Blueprint $t) => $t->timestamp('issued_at')->nullable(),
            'pdf_path'       => fn (Blueprint $t) => $t->string('pdf_path')->nullable(),
            'issued_by'      => fn (Blueprint $t) => $t->unsignedBigInteger('issued_by')->nullable(),
        ]);
    }

    public function down(): void
    {
        // Os dados nunca são apagados por reversão.
    }
};
