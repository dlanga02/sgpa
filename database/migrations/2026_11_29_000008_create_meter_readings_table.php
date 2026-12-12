<?php

use App\Support\SchemaHelper;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        SchemaHelper::ensure('meter_readings', [
            'meter_id'         => fn (Blueprint $t) => $t->unsignedBigInteger('meter_id')->index(),
            'connection_id'    => fn (Blueprint $t) => $t->unsignedBigInteger('connection_id')->index(),
            'billing_period'   => fn (Blueprint $t) => $t->string('billing_period', 7)->index(),
            'previous_reading' => fn (Blueprint $t) => $t->decimal('previous_reading', 12, 3)->default(0),
            'current_reading'  => fn (Blueprint $t) => $t->decimal('current_reading', 12, 3)->default(0),
            'consumption'      => fn (Blueprint $t) => $t->decimal('consumption', 12, 3)->default(0),
            'reading_date'     => fn (Blueprint $t) => $t->date('reading_date')->nullable(),
            'reading_type'     => fn (Blueprint $t) => $t->string('reading_type', 20)->default('real'),
            'reader_id'        => fn (Blueprint $t) => $t->unsignedBigInteger('reader_id')->nullable(),
            'photo_path'       => fn (Blueprint $t) => $t->string('photo_path')->nullable(),
            'notes'            => fn (Blueprint $t) => $t->text('notes')->nullable(),
            'is_abnormal'      => fn (Blueprint $t) => $t->boolean('is_abnormal')->default(false),
            'abnormal_reason'  => fn (Blueprint $t) => $t->string('abnormal_reason')->nullable(),
            'reset_reason'     => fn (Blueprint $t) => $t->string('reset_reason')->nullable(),
            'status'           => fn (Blueprint $t) => $t->string('status', 20)->default('valida')->index(),
            'void_reason'      => fn (Blueprint $t) => $t->string('void_reason')->nullable(),
            'voided_by'        => fn (Blueprint $t) => $t->unsignedBigInteger('voided_by')->nullable(),
            'voided_at'        => fn (Blueprint $t) => $t->timestamp('voided_at')->nullable(),
        ]);
    }

    public function down(): void
    {
        // Os dados nunca são apagados por reversão.
    }
};
