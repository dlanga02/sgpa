<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Tariff extends Model
{
    public const MODES = [
        'progressiva' => 'Progressiva (cada escalão com o seu preço)',
        'unica'       => 'Preço único (a faixa de consumo define o preço de todos os m³)',
    ];

    public const STATUSES = ['activa' => 'Activa', 'inactiva' => 'Inactiva'];

    protected $fillable = [
        'name', 'tariff_type', 'mode', 'fixed_fee', 'service_fee', 'min_billable',
        'effective_date', 'expiry_date', 'status',
    ];

    protected $casts = [
        'effective_date' => 'date',
        'expiry_date'    => 'date',
    ];

    public function rules(): HasMany
    {
        return $this->hasMany(TariffRule::class)->orderBy('min_consumption');
    }
}
