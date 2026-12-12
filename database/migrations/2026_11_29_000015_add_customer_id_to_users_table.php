<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('users', 'customer_id')) {
            Schema::table('users', function (Blueprint $table) {
                $table->unsignedBigInteger('customer_id')->nullable()->index();
            });
        }
    }

    public function down(): void
    {
        // Não se remove a ligação ao consumidor.
    }
};
