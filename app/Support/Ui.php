<?php

namespace App\Support;

use Carbon\CarbonInterface;

/** Pequenos ajudantes de apresentação, partilhados por todas as views. */
class Ui
{
    private const PILLS = [
        'invoice'       => ['pendente' => 'warn', 'parcial' => 'warn', 'paga' => 'ok', 'vencida' => 'bad', 'anulada' => 'off'],
        'payment'       => ['confirmado' => 'ok', 'estornado' => 'bad'],
        'tariff'        => ['activa' => 'ok', 'inactiva' => 'off'],
        'reading'       => ['valida' => 'ok', 'anulada' => 'off'],
        'disconnection' => ['ordenado' => 'warn', 'executado' => 'bad', 'cancelado' => 'off'],
        'reconnection'  => ['executado' => 'ok'],
        'complaint'     => ['aberta' => 'warn', 'em_analise' => 'warn', 'resolvida' => 'ok', 'rejeitada' => 'off', 'encerrada' => 'off'],
        'cash'          => ['aberta' => 'warn', 'fechada' => 'ok'],
        'penalty'       => ['pendente' => 'warn', 'facturada' => 'ok', 'cancelada' => 'off'],
    ];

    private const LABELS = [
        'em_analise' => 'Em análise',
        'em_stock'   => 'Em stock',
        'valida'     => 'Válida',
    ];

    public static function label(?string $status): string
    {
        if ($status === null || $status === '') {
            return '—';
        }

        return self::LABELS[$status] ?? ucfirst(str_replace('_', ' ', $status));
    }

    /** Etiqueta colorida (HTML já escapado). */
    public static function pill(string $domain, ?string $status): string
    {
        $class = self::PILLS[$domain][$status] ?? 'off';

        return '<span class="sg-pill ' . $class . '">' . e(self::label($status)) . '</span>';
    }

    public static function mt(mixed $value): string
    {
        return number_format((float) $value, 2, ',', ' ') . ' MT';
    }

    public static function num(mixed $value, int $decimals = 2): string
    {
        return number_format((float) $value, $decimals, ',', ' ');
    }

    public static function m3(mixed $value): string
    {
        return number_format((float) $value, 3, ',', ' ') . ' m³';
    }

    public static function date(mixed $date, string $format = 'd/m/Y'): string
    {
        return $date instanceof CarbonInterface ? $date->format($format) : '—';
    }
}
