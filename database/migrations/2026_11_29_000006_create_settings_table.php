<?php

use App\Support\SchemaHelper;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        SchemaHelper::ensure('settings', [
            'key'   => fn (Blueprint $t) => $t->string('key', 100)->unique(),
            'value' => fn (Blueprint $t) => $t->text('value')->nullable(),
        ]);
    }

    public function down(): void
    {
        // Os dados nunca são apagados por reversão.
    }
};
