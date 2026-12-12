<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class Setting extends Model
{
    public const DEFAULTS = [
        'brand.name'                => 'SGPA',
        'brand.tagline'             => 'Gestão e cobrança de água',
        'org.name'                  => 'Sistema de Abastecimento de Água',
        'org.nuit'                  => '',
        'org.address'               => '',
        'org.phone'                 => '',
        'org.email'                 => '',
        'billing.due_days'          => 15,
        'billing.penalty_percent'   => 5,
        'billing.grace_days'        => 0,
        'fees.disconnection'        => 0,
        'fees.reconnection'         => 0,
        'reading.abnormal_factor'   => 2.5,
        'reading.estimate_months'   => 3,
        'payments.methods'          => 'Numerário,M-Pesa,e-Mola,Transferência bancária,POS',
        'cash.require_open_session' => 0,
        'proofs.ai_enabled'         => 1,
        'proofs.auto_approve'       => 0,
        'sms.enabled'               => 1,
        'proofs.model'              => 'claude-sonnet-5-5',
        'proofs.receivers'          => '',
        'proofs.max_age_days'       => 30,
    ];

    protected $fillable = ['key', 'value'];

    /** Valor guardado; se não existir, o valor por defeito. */
    public static function get(string $key, mixed $default = null): mixed
    {
        try {
            $all = Cache::rememberForever('sgpa.settings', fn () => static::query()->pluck('value', 'key')->all());
        } catch (\Throwable $e) {
            $all = [];
        }

        if (array_key_exists($key, $all) && $all[$key] !== null && $all[$key] !== '') {
            return $all[$key];
        }

        return $default ?? (self::DEFAULTS[$key] ?? null);
    }

    public static function put(string $key, mixed $value): void
    {
        static::updateOrCreate(['key' => $key], ['value' => (string) $value]);
        Cache::forget('sgpa.settings');
    }
}
