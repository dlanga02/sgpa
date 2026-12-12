<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Meter extends Model
{
    public const STATUSES = [
        'activo'   => 'Activo',
        'avariado' => 'Avariado',
        'em_stock' => 'Em stock',
        'retirado' => 'Retirado',
    ];

    protected $fillable = [
        'meter_number', 'brand', 'model', 'serial_number', 'connection_id',
        'installation_date', 'removal_date', 'initial_reading', 'status',
    ];

    protected $casts = [
        'installation_date' => 'date',
        'removal_date'      => 'date',
        'initial_reading'   => 'decimal:3',
    ];

    public function connection(): BelongsTo
    {
        return $this->belongsTo(WaterConnection::class, 'connection_id');
    }
}
