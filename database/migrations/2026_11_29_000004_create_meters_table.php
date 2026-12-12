<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('meters')) {
            Schema::create('meters', function (Blueprint $table) {
                $table->id();
                $table->string('meter_number', 50)->unique();
                $table->string('brand')->nullable();
                $table->string('model')->nullable();
                $table->string('serial_number')->nullable();
                $table->unsignedBigInteger('connection_id')->nullable()->index();
                $table->date('installation_date')->nullable();
                $table->date('removal_date')->nullable();
                $table->decimal('initial_reading', 12, 3)->default(0);
                $table->string('status', 20)->default('em_stock')->index();
                $table->timestamps();
            });

            try {
                Schema::table('meters', function (Blueprint $table) {
                    $table->foreign('connection_id')->references('id')->on('water_connections');
                });
            } catch (\Throwable $e) {
                // segue sem a restrição
            }

            return;
        }

        Schema::table('meters', function (Blueprint $table) {
            $add = fn (string $col, callable $def) => Schema::hasColumn('meters', $col) ?: $def();

            $add('meter_number', fn () => $table->string('meter_number', 50)->nullable()->unique());
            $add('brand', fn () => $table->string('brand')->nullable());
            $add('model', fn () => $table->string('model')->nullable());
            $add('serial_number', fn () => $table->string('serial_number')->nullable());
            $add('connection_id', fn () => $table->unsignedBigInteger('connection_id')->nullable()->index());
            $add('installation_date', fn () => $table->date('installation_date')->nullable());
            $add('removal_date', fn () => $table->date('removal_date')->nullable());
            $add('initial_reading', fn () => $table->decimal('initial_reading', 12, 3)->default(0));
            $add('status', fn () => $table->string('status', 20)->default('em_stock'));
            $add('created_at', fn () => $table->timestamps());
        });
    }

    public function down(): void
    {
        // Contadores retirados nunca se apagam do histórico.
    }
};
