<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Payment extends Model
{
    /** Método que conta para o dinheiro físico da caixa. */
    public const CASH_METHOD = 'Numerário';

    protected $guarded = [];

    protected $casts = [
        'amount'             => 'float',
        'unallocated_amount' => 'float',
        'payment_date'       => 'datetime',
        'reversed_at'        => 'datetime',
    ];

    /** Métodos de pagamento configurados (Configurações → métodos). */
    public static function methods(): array
    {
        $list = array_values(array_filter(array_map('trim', explode(',', (string) Setting::get('payments.methods')))));

        return $list ?: [self::CASH_METHOD];
    }

    public static function isCash(?string $method): bool
    {
        return mb_strtolower(trim((string) $method)) === mb_strtolower(self::CASH_METHOD);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function receiver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_by');
    }

    public function reverser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reversed_by');
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(CashSession::class, 'cash_session_id');
    }

    public function allocations(): HasMany
    {
        return $this->hasMany(PaymentAllocation::class);
    }

    public function receipt(): HasOne
    {
        return $this->hasOne(Receipt::class);
    }
}
