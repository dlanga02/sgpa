<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('water_connections')) {
            Schema::create('water_connections', function (Blueprint $table) {
                $table->id();
                $table->string('connection_code', 40)->unique();
                $table->unsignedBigInteger('customer_id')->index();
                $table->string('connection_type', 30)->default('Doméstica');
                $table->string('address')->nullable();
                $table->string('neighborhood')->nullable()->index();
                $table->date('installation_date')->nullable();
                $table->string('status', 20)->default('activa')->index();
                $table->decimal('latitude', 10, 7)->nullable();
                $table->decimal('longitude', 10, 7)->nullable();
                $table->timestamps();
            });

            // Chave estrangeira em separado: se a tabela customers antiga tiver
            // outro tipo de id, a migration não falha por causa disso.
            try {
                Schema::table('water_connections', function (Blueprint $table) {
                    $table->foreign('customer_id')->references('id')->on('customers');
                });
            } catch (\Throwable $e) {
                // segue sem a restrição
            }

            return;
        }

        Schema::table('water_connections', function (Blueprint $table) {
            $add = fn (string $col, callable $def) => Schema::hasColumn('water_connections', $col) ?: $def();

            $add('connection_code', fn () => $table->string('connection_code', 40)->nullable()->unique());
            $add('customer_id', fn () => $table->unsignedBigInteger('customer_id')->nullable()->index());
            $add('connection_type', fn () => $table->string('connection_type', 30)->default('Doméstica'));
            $add('address', fn () => $table->string('address')->nullable());
            $add('neighborhood', fn () => $table->string('neighborhood')->nullable());
            $add('installation_date', fn () => $table->date('installation_date')->nullable());
            $add('status', fn () => $table->string('status', 20)->default('activa'));
            $add('latitude', fn () => $table->decimal('latitude', 10, 7)->nullable());
            $add('longitude', fn () => $table->decimal('longitude', 10, 7)->nullable());
            $add('created_at', fn () => $table->timestamps());
        });
    }

    public function down(): void
    {
        // Não apaga a tabela, para não perder dados.
    }
};
