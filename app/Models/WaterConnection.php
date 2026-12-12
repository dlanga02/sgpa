<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class WaterConnection extends Model
{
    public const TYPES = ['Doméstica', 'Comercial', 'Institucional', 'Social'];

    public const STATUSES = [
        'activa'   => 'Activa',
        'suspensa' => 'Suspensa',
        'cortada'  => 'Cortada',
        'inactiva' => 'Inactiva',
    ];

    protected $fillable = [
        'customer_id', 'connection_type', 'address', 'neighborhood',
        'installation_date', 'status', 'latitude', 'longitude',
    ];

    protected $casts = [
        'installation_date' => 'date',
    ];

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /** Todos os contadores que já passaram pela ligação (o histórico nunca se apaga). */
    public function meters(): HasMany
    {
        return $this->hasMany(Meter::class, 'connection_id')->orderByDesc('id');
    }

    /** Contador instalado neste momento. */
    public function activeMeter(): HasOne
    {
        return $this->hasOne(Meter::class, 'connection_id')
            ->whereNull('removal_date')
            ->whereIn('status', ['activo', 'avariado'])
            ->orderByDesc('id');
    }

    public function readings(): HasMany
    {
        return $this->hasMany(MeterReading::class, 'connection_id');
    }
}
