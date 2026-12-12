<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Colunas de texto opcionais, na ordem do documento de especificação. */
    private const TEXT_COLUMNS = [
        'document_type', 'document_number', 'nuit', 'phone', 'alternate_phone',
        'email', 'province', 'district', 'neighborhood', 'quarter', 'address',
    ];

    public function up(): void
    {
        if (! Schema::hasTable('customers')) {
            Schema::create('customers', function (Blueprint $table) {
                $table->id();
                $table->string('customer_code', 40)->unique();
                $table->string('full_name');
                foreach (self::TEXT_COLUMNS as $col) {
                    $table->string($col)->nullable();
                }
                $table->string('status', 20)->default('activo');
                $table->timestamps();

                $table->index('full_name');
                $table->index('neighborhood');
            });

            return;
        }

        // A tabela já existe (criada à mão): só acrescenta o que faltar.
        Schema::table('customers', function (Blueprint $table) {
            if (! Schema::hasColumn('customers', 'customer_code')) {
                $table->string('customer_code', 40)->nullable()->unique();
            }
            if (! Schema::hasColumn('customers', 'full_name')) {
                $table->string('full_name')->nullable();
            }
            foreach (self::TEXT_COLUMNS as $col) {
                if (! Schema::hasColumn('customers', $col)) {
                    $table->string($col)->nullable();
                }
            }
            if (! Schema::hasColumn('customers', 'status')) {
                $table->string('status', 20)->default('activo');
            }
            if (! Schema::hasColumn('customers', 'created_at')) {
                $table->timestamps();
            }
        });
    }

    public function down(): void
    {
        // Não apaga a tabela, para não perder dados de consumidores.
    }
};
