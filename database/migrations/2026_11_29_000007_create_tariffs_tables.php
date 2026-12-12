<?php

use App\Support\SchemaHelper;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        SchemaHelper::ensure('tariffs', [
            'name'           => fn (Blueprint $t) => $t->string('name'),
            'tariff_type'    => fn (Blueprint $t) => $t->string('tariff_type', 30)->default('Doméstica'),
            'mode'           => fn (Blueprint $t) => $t->string('mode', 20)->default('progressiva'),
            'fixed_fee'      => fn (Blueprint $t) => $t->decimal('fixed_fee', 12, 2)->default(0),
            'service_fee'    => fn (Blueprint $t) => $t->decimal('service_fee', 12, 2)->default(0),
            'effective_date' => fn (Blueprint $t) => $t->date('effective_date')->nullable(),
            'expiry_date'    => fn (Blueprint $t) => $t->date('expiry_date')->nullable(),
            'status'         => fn (Blueprint $t) => $t->string('status', 20)->default('activa')->index(),
        ]);

        SchemaHelper::ensure('tariff_rules', [
            'tariff_id'       => fn (Blueprint $t) => $t->unsignedBigInteger('tariff_id')->index(),
            'min_consumption' => fn (Blueprint $t) => $t->decimal('min_consumption', 12, 3)->default(0),
            'max_consumption' => fn (Blueprint $t) => $t->decimal('max_consumption', 12, 3)->nullable(),
            'price_per_m3'    => fn (Blueprint $t) => $t->decimal('price_per_m3', 12, 2)->default(0),
        ]);

        SchemaHelper::tryForeign('tariff_rules', 'tariff_id', 'tariffs');
    }

    public function down(): void
    {
        // Os dados nunca são apagados por reversão.
    }
};
