<?php

use App\Support\SchemaHelper;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;

return new class extends Migration
{
    public function up(): void
    {
        SchemaHelper::ensure('sms_messages', [
            'customer_id'  => fn (Blueprint $t) => $t->unsignedBigInteger('customer_id')->nullable()->index(),
            'phone'        => fn (Blueprint $t) => $t->string('phone', 20),
            'body'         => fn (Blueprint $t) => $t->text('body'),
            'status'       => fn (Blueprint $t) => $t->string('status', 20)->default('pendente')->index(),
            'driver'       => fn (Blueprint $t) => $t->string('driver', 20)->default('log'),
            'response'     => fn (Blueprint $t) => $t->text('response')->nullable(),
            'related_type' => fn (Blueprint $t) => $t->string('related_type', 30)->nullable(),
            'related_id'   => fn (Blueprint $t) => $t->unsignedBigInteger('related_id')->nullable(),
        ]);
    }

    public function down(): void
    {
        // O registo de SMS enviados não se apaga.
    }
};
