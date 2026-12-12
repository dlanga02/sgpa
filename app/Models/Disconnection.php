<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Disconnection extends Model
{
    public const REASONS = [
        'falta_pagamento' => 'Falta de pagamento',
        'fraude'          => 'Suspeita de fraude ou ligação ilegal',
        'pedido_cliente'  => 'Pedido do consumidor',
        'outro'           => 'Outro motivo',
    ];

    protected $guarded = [];

    protected $casts = [
        'executed_at'   => 'datetime',
        'cancelled_at'  => 'datetime',
        'debt_at_order' => 'float',
        'fee_amount'    => 'float',
    ];

    public function connection(): BelongsTo
    {
        return $this->belongsTo(WaterConnection::class, 'connection_id');
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function orderer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'ordered_by');
    }

    public function executor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'executed_by');
    }

    public function canceller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancelled_by');
    }

    public function reconnection(): HasOne
    {
        return $this->hasOne(Reconnection::class);
    }
}
