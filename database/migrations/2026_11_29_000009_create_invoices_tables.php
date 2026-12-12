<?php

use App\Support\SchemaHelper;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;

return new class extends Migration
{
    public function up(): void
    {
        SchemaHelper::ensure('invoices', [
            'invoice_number'  => fn (Blueprint $t) => $t->string('invoice_number', 40)->unique(),
            'customer_id'     => fn (Blueprint $t) => $t->unsignedBigInteger('customer_id')->index(),
            'connection_id'   => fn (Blueprint $t) => $t->unsignedBigInteger('connection_id')->nullable()->index(),
            'reading_id'      => fn (Blueprint $t) => $t->unsignedBigInteger('reading_id')->nullable()->index(),
            'tariff_id'       => fn (Blueprint $t) => $t->unsignedBigInteger('tariff_id')->nullable(),
            'billing_period'  => fn (Blueprint $t) => $t->string('billing_period', 7)->nullable()->index(),
            'issue_date'      => fn (Blueprint $t) => $t->date('issue_date')->nullable(),
            'due_date'        => fn (Blueprint $t) => $t->date('due_date')->nullable()->index(),
            'consumption'     => fn (Blueprint $t) => $t->decimal('consumption', 12, 3)->default(0),
            'subtotal'        => fn (Blueprint $t) => $t->decimal('subtotal', 14, 2)->default(0),
            'fixed_fee'       => fn (Blueprint $t) => $t->decimal('fixed_fee', 14, 2)->default(0),
            'fees'            => fn (Blueprint $t) => $t->decimal('fees', 14, 2)->default(0),
            'penalties'       => fn (Blueprint $t) => $t->decimal('penalties', 14, 2)->default(0),
            'discount'        => fn (Blueprint $t) => $t->decimal('discount', 14, 2)->default(0),
            'discount_reason' => fn (Blueprint $t) => $t->string('discount_reason')->nullable(),
            'total_amount'    => fn (Blueprint $t) => $t->decimal('total_amount', 14, 2)->default(0),
            'paid_amount'     => fn (Blueprint $t) => $t->decimal('paid_amount', 14, 2)->default(0),
            'balance'         => fn (Blueprint $t) => $t->decimal('balance', 14, 2)->default(0),
            'status'          => fn (Blueprint $t) => $t->string('status', 20)->default('pendente')->index(),
            'notes'           => fn (Blueprint $t) => $t->text('notes')->nullable(),
            'created_by'      => fn (Blueprint $t) => $t->unsignedBigInteger('created_by')->nullable(),
            'cancelled_at'    => fn (Blueprint $t) => $t->timestamp('cancelled_at')->nullable(),
            'cancelled_by'    => fn (Blueprint $t) => $t->unsignedBigInteger('cancelled_by')->nullable(),
            'cancel_reason'   => fn (Blueprint $t) => $t->string('cancel_reason')->nullable(),
        ]);

        SchemaHelper::ensure('invoice_items', [
            'invoice_id'  => fn (Blueprint $t) => $t->unsignedBigInteger('invoice_id')->index(),
            'type'        => fn (Blueprint $t) => $t->string('type', 20)->default('consumo'),
            'description' => fn (Blueprint $t) => $t->string('description'),
            'quantity'    => fn (Blueprint $t) => $t->decimal('quantity', 12, 3)->default(1),
            'unit_price'  => fn (Blueprint $t) => $t->decimal('unit_price', 14, 2)->default(0),
            'amount'      => fn (Blueprint $t) => $t->decimal('amount', 14, 2)->default(0),
        ]);

        SchemaHelper::tryForeign('invoice_items', 'invoice_id', 'invoices');
    }

    public function down(): void
    {
        // Os dados nunca são apagados por reversão.
    }
};
