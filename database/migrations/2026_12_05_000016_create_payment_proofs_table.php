<?php

use App\Support\SchemaHelper;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;

return new class extends Migration
{
    public function up(): void
    {
        SchemaHelper::ensure('payment_proofs', [
            'source'              => fn (Blueprint $t) => $t->string('source', 20)->default('caixa'),
            'submitted_by'        => fn (Blueprint $t) => $t->unsignedBigInteger('submitted_by')->nullable(),
            'customer_id'         => fn (Blueprint $t) => $t->unsignedBigInteger('customer_id')->nullable()->index(),
            'input_type'          => fn (Blueprint $t) => $t->string('input_type', 10)->default('text'),
            'file_path'           => fn (Blueprint $t) => $t->string('file_path')->nullable(),
            'original_name'       => fn (Blueprint $t) => $t->string('original_name')->nullable(),
            'file_hash'           => fn (Blueprint $t) => $t->string('file_hash', 64)->index(),
            'raw_text'            => fn (Blueprint $t) => $t->text('raw_text')->nullable(),
            'note'                => fn (Blueprint $t) => $t->string('note')->nullable(),
            'status'              => fn (Blueprint $t) => $t->string('status', 20)->default('recebido')->index(),
            'model'               => fn (Blueprint $t) => $t->string('model', 80)->nullable(),
            'extracted'           => fn (Blueprint $t) => $t->json('extracted')->nullable(),
            'data'                => fn (Blueprint $t) => $t->json('data')->nullable(),
            'extraction_error'    => fn (Blueprint $t) => $t->text('extraction_error')->nullable(),
            'transaction_id'      => fn (Blueprint $t) => $t->string('transaction_id', 100)->nullable()->index(),
            'issues'              => fn (Blueprint $t) => $t->json('issues')->nullable(),
            'matched_customer_id' => fn (Blueprint $t) => $t->unsignedBigInteger('matched_customer_id')->nullable(),
            'matched_invoice_id'  => fn (Blueprint $t) => $t->unsignedBigInteger('matched_invoice_id')->nullable(),
            'payment_id'          => fn (Blueprint $t) => $t->unsignedBigInteger('payment_id')->nullable(),
            'reviewed_by'         => fn (Blueprint $t) => $t->unsignedBigInteger('reviewed_by')->nullable(),
            'reviewed_at'         => fn (Blueprint $t) => $t->timestamp('reviewed_at')->nullable(),
            'reject_reason'       => fn (Blueprint $t) => $t->string('reject_reason')->nullable(),
        ]);
    }

    public function down(): void
    {
        // Os comprovativos nunca se apagam: servem de prova na auditoria.
    }
};
