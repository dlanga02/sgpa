<?php

use App\Support\SchemaHelper;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        SchemaHelper::ensure('audit_logs', [
            'user_id'    => fn (Blueprint $t) => $t->unsignedBigInteger('user_id')->nullable()->index(),
            'action'     => fn (Blueprint $t) => $t->string('action', 100)->index(),
            'entity'     => fn (Blueprint $t) => $t->string('entity', 100)->nullable(),
            'entity_id'  => fn (Blueprint $t) => $t->unsignedBigInteger('entity_id')->nullable(),
            'old_values' => fn (Blueprint $t) => $t->json('old_values')->nullable(),
            'new_values' => fn (Blueprint $t) => $t->json('new_values')->nullable(),
            'ip_address' => fn (Blueprint $t) => $t->string('ip_address', 45)->nullable(),
            'created_at' => fn (Blueprint $t) => $t->timestamp('created_at')->nullable()->index(),
        ], timestamps: false);
    }

    public function down(): void
    {
        // Os dados nunca são apagados por reversão.
    }
};
