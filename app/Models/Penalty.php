<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Multas e taxas (de corte e de religação) que entram na factura seguinte do consumidor. */
class Penalty extends Model
{
    public const TYPES = [
        'multa'         => 'Multa por atraso',
        'taxa_corte'    => 'Taxa de corte',
        'taxa_religacao' => 'Taxa de religação',
    ];

    protected $guarded = [];

    protected $casts = ['amount' => 'float'];

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }
}
