<?php

use App\Support\SchemaHelper;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;

return new class extends Migration
{
    public function up(): void
    {
        SchemaHelper::ensure('notifications', [
            'customer_id' => fn (Blueprint $t) => $t->unsignedBigInteger('customer_id')->nullable()->index(),
            'type'        => fn (Blueprint $t) => $t->string('type', 50)->default('aviso'),
            'title'       => fn (Blueprint $t) => $t->string('title'),
            'message'     => fn (Blueprint $t) => $t->text('message')->nullable(),
            'channel'     => fn (Blueprint $t) => $t->string('channel', 20)->default('portal'),
            'data'        => fn (Blueprint $t) => $t->json('data')->nullable(),
            'read_at'     => fn (Blueprint $t) => $t->timestamp('read_at')->nullable(),
        ]);
    }

    public function down(): void
    {
        // Os dados nunca são apagados por reversão.
    }
};
