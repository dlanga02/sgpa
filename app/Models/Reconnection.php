<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Reconnection extends Model
{
    protected $guarded = [];

    protected $casts = [
        'executed_at'          => 'datetime',
        'authorized_with_debt' => 'boolean',
        'debt_at_reconnection' => 'float',
        'fee_amount'           => 'float',
    ];

    public function disconnection(): BelongsTo
    {
        return $this->belongsTo(Disconnection::class);
    }

    public function connection(): BelongsTo
    {
        return $this->belongsTo(WaterConnection::class, 'connection_id');
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function executor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'executed_by');
    }
}
