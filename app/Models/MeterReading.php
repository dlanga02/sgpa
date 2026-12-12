<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MeterReading extends Model
{
    public const TYPES = ['real' => 'Real', 'estimada' => 'Estimada'];

    protected $guarded = [];

    protected $casts = [
        'reading_date'     => 'date',
        'is_abnormal'      => 'boolean',
        'voided_at'        => 'datetime',
        'previous_reading' => 'float',
        'current_reading'  => 'float',
        'consumption'      => 'float',
    ];

    public function meter(): BelongsTo
    {
        return $this->belongsTo(Meter::class);
    }

    public function connection(): BelongsTo
    {
        return $this->belongsTo(WaterConnection::class, 'connection_id');
    }

    public function reader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reader_id');
    }
}
