<?php

namespace App\Support;

use Closure;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Ajuda as migrations a funcionarem tanto numa base nova como numa base onde
 * a tabela já foi criada à mão: cria a tabela se não existir; se existir,
 * só acrescenta as colunas que faltarem.
 */
class SchemaHelper
{
    /**
     * @param  array<string, Closure(Blueprint): mixed>  $defs  coluna => definição
     */
    public static function ensure(string $table, array $defs, bool $timestamps = true, ?Closure $onCreate = null): void
    {
        if (! Schema::hasTable($table)) {
            Schema::create($table, function (Blueprint $t) use ($defs, $timestamps, $onCreate) {
                $t->id();
                foreach ($defs as $define) {
                    $define($t);
                }
                if ($timestamps) {
                    $t->timestamps();
                }
                if ($onCreate) {
                    $onCreate($t);
                }
            });

            return;
        }

        foreach ($defs as $column => $define) {
            if (! Schema::hasColumn($table, $column)) {
                Schema::table($table, fn (Blueprint $t) => $define($t));
            }
        }

        if ($timestamps && ! Schema::hasColumn($table, 'created_at')) {
            Schema::table($table, fn (Blueprint $t) => $t->timestamps());
        }
    }

    /** Cria a chave estrangeira se possível; se não for, a migration segue sem ela. */
    public static function tryForeign(string $table, string $column, string $refTable): void
    {
        try {
            Schema::table($table, fn (Blueprint $t) => $t->foreign($column)->references('id')->on($refTable));
        } catch (\Throwable $e) {
            // sem restrição
        }
    }
}
