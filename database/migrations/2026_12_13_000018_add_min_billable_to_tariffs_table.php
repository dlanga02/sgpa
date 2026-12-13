<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('tariffs', 'min_billable')) {
            Schema::table('tariffs', function (Blueprint $table) {
                $table->decimal('min_billable', 12, 3)->default(0);
            });
        }
    }

    public function down(): void
    {
        // Não se remove a coluna, para não perder tarifas.
    }
};
