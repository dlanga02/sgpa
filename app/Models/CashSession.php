<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

class CashSession extends Model
{
    protected $guarded = [];

    protected $casts = [
        'opened_at'       => 'datetime',
        'closed_at'       => 'datetime',
        'opening_balance' => 'float',
        'total_collected' => 'float',
        'total_reversed'  => 'float',
        'expected_cash'   => 'float',
        'counted_cash'    => 'float',
        'difference'      => 'float',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class, 'cash_session_id');
    }

    /** Totais calculados a partir dos pagamentos da sessão. */
    public function summary(): array
    {
        $confirmed = fn () => $this->payments()->where('status', 'confirmado');

        $byMethod = $confirmed()
            ->select('payment_method', DB::raw('COUNT(*) as n'), DB::raw('SUM(amount) as total'))
            ->groupBy('payment_method')
            ->orderBy('payment_method')
            ->get();

        $collected = (float) $confirmed()->sum('amount');
        $cash      = (float) $confirmed()->where('payment_method', Payment::CASH_METHOD)->sum('amount');
        $reversed  = (float) $this->payments()->where('status', 'estornado')->sum('amount');

        return [
            'by_method' => $byMethod,
            'collected' => round($collected, 2),
            'cash'      => round($cash, 2),
            'reversed'  => round($reversed, 2),
            'expected'  => round((float) $this->opening_balance + $cash, 2),
        ];
    }
}
