<?php

use App\Support\SchemaHelper;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;

return new class extends Migration
{
    public function up(): void
    {
        SchemaHelper::ensure('complaints', [
            'protocol'        => fn (Blueprint $t) => $t->string('protocol', 40)->unique(),
            'customer_id'     => fn (Blueprint $t) => $t->unsignedBigInteger('customer_id')->index(),
            'connection_id'   => fn (Blueprint $t) => $t->unsignedBigInteger('connection_id')->nullable(),
            'type'            => fn (Blueprint $t) => $t->string('type', 30)->default('outro'),
            'description'     => fn (Blueprint $t) => $t->text('description'),
            'status'          => fn (Blueprint $t) => $t->string('status', 20)->default('aberta')->index(),
            'source'          => fn (Blueprint $t) => $t->string('source', 20)->default('interna'),
            'assigned_to'     => fn (Blueprint $t) => $t->unsignedBigInteger('assigned_to')->nullable(),
            'resolution'      => fn (Blueprint $t) => $t->text('resolution')->nullable(),
            'attachment_path' => fn (Blueprint $t) => $t->string('attachment_path')->nullable(),
            'created_by'      => fn (Blueprint $t) => $t->unsignedBigInteger('created_by')->nullable(),
            'closed_at'       => fn (Blueprint $t) => $t->timestamp('closed_at')->nullable(),
        ]);
    }

    public function down(): void
    {
        // As reclamações nunca se apagam.
    }
};
