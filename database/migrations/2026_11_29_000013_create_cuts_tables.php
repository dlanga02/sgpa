<?php

use App\Support\SchemaHelper;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;

return new class extends Migration
{
    public function up(): void
    {
        SchemaHelper::ensure('disconnections', [
            'connection_id'  => fn (Blueprint $t) => $t->unsignedBigInteger('connection_id')->index(),
            'customer_id'    => fn (Blueprint $t) => $t->unsignedBigInteger('customer_id')->index(),
            'reason_type'    => fn (Blueprint $t) => $t->string('reason_type', 30)->default('falta_pagamento'),
            'reason'         => fn (Blueprint $t) => $t->string('reason')->nullable(),
            'notes'          => fn (Blueprint $t) => $t->text('notes')->nullable(),
            'debt_at_order'  => fn (Blueprint $t) => $t->decimal('debt_at_order', 14, 2)->default(0),
            'ordered_by'     => fn (Blueprint $t) => $t->unsignedBigInteger('ordered_by')->nullable(),
            'status'         => fn (Blueprint $t) => $t->string('status', 20)->default('ordenado')->index(),
            'executed_by'    => fn (Blueprint $t) => $t->unsignedBigInteger('executed_by')->nullable(),
            'executed_at'    => fn (Blueprint $t) => $t->dateTime('executed_at')->nullable(),
            'photo_path'     => fn (Blueprint $t) => $t->string('photo_path')->nullable(),
            'fee_amount'     => fn (Blueprint $t) => $t->decimal('fee_amount', 14, 2)->default(0),
            'cancelled_by'   => fn (Blueprint $t) => $t->unsignedBigInteger('cancelled_by')->nullable(),
            'cancelled_at'   => fn (Blueprint $t) => $t->timestamp('cancelled_at')->nullable(),
            'cancel_reason'  => fn (Blueprint $t) => $t->string('cancel_reason')->nullable(),
        ]);

        SchemaHelper::ensure('reconnections', [
            'disconnection_id'      => fn (Blueprint $t) => $t->unsignedBigInteger('disconnection_id')->index(),
            'connection_id'         => fn (Blueprint $t) => $t->unsignedBigInteger('connection_id')->index(),
            'customer_id'           => fn (Blueprint $t) => $t->unsignedBigInteger('customer_id')->index(),
            'debt_at_reconnection'  => fn (Blueprint $t) => $t->decimal('debt_at_reconnection', 14, 2)->default(0),
            'authorized_with_debt'  => fn (Blueprint $t) => $t->boolean('authorized_with_debt')->default(false),
            'authorization_reason'  => fn (Blueprint $t) => $t->string('authorization_reason')->nullable(),
            'fee_amount'            => fn (Blueprint $t) => $t->decimal('fee_amount', 14, 2)->default(0),
            'notes'                 => fn (Blueprint $t) => $t->text('notes')->nullable(),
            'photo_path'            => fn (Blueprint $t) => $t->string('photo_path')->nullable(),
            'executed_by'           => fn (Blueprint $t) => $t->unsignedBigInteger('executed_by')->nullable(),
            'executed_at'           => fn (Blueprint $t) => $t->dateTime('executed_at')->nullable(),
            'status'                => fn (Blueprint $t) => $t->string('status', 20)->default('executado'),
        ]);
    }

    public function down(): void
    {
        // Cortes e restabelecimentos nunca se apagam do histórico.
    }
};
