<?php

use App\Support\SchemaHelper;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;

return new class extends Migration
{
    public function up(): void
    {
        SchemaHelper::ensure('penalties', [
            'customer_id'         => fn (Blueprint $t) => $t->unsignedBigInteger('customer_id')->index(),
            'invoice_id'          => fn (Blueprint $t) => $t->unsignedBigInteger('invoice_id')->nullable()->index(),
            'type'                => fn (Blueprint $t) => $t->string('type', 20)->default('multa'),
            'description'         => fn (Blueprint $t) => $t->string('description'),
            'amount'              => fn (Blueprint $t) => $t->decimal('amount', 14, 2)->default(0),
            'status'              => fn (Blueprint $t) => $t->string('status', 20)->default('pendente')->index(),
            'applied_invoice_id'  => fn (Blueprint $t) => $t->unsignedBigInteger('applied_invoice_id')->nullable()->index(),
            'created_by'          => fn (Blueprint $t) => $t->unsignedBigInteger('created_by')->nullable(),
        ]);
    }

    public function down(): void
    {
        // Os dados nunca são apagados por reversão.
    }
};
