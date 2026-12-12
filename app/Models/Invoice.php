<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Invoice extends Model
{
    public const STATUSES = [
        'pendente' => 'Pendente',
        'parcial'  => 'Parcial',
        'paga'     => 'Paga',
        'vencida'  => 'Vencida',
        'anulada'  => 'Anulada',
    ];

    protected $guarded = [];

    protected $casts = [
        'issue_date'   => 'date',
        'due_date'     => 'date',
        'cancelled_at' => 'datetime',
        'consumption'  => 'float',
        'subtotal'     => 'float',
        'fixed_fee'    => 'float',
        'fees'         => 'float',
        'penalties'    => 'float',
        'discount'     => 'float',
        'total_amount' => 'float',
        'paid_amount'  => 'float',
        'balance'      => 'float',
    ];

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function connection(): BelongsTo
    {
        return $this->belongsTo(WaterConnection::class, 'connection_id');
    }

    public function reading(): BelongsTo
    {
        return $this->belongsTo(MeterReading::class, 'reading_id');
    }

    public function tariff(): BelongsTo
    {
        return $this->belongsTo(Tariff::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function allocations(): HasMany
    {
        return $this->hasMany(PaymentAllocation::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(InvoiceItem::class)->orderBy('id');
    }

    /** Facturas com valor por pagar. */
    public function scopeOpen(Builder $query): Builder
    {
        return $query->whereIn('status', ['pendente', 'parcial', 'vencida'])->where('balance', '>', 0);
    }

    /** Recalcula saldo e estado a partir do valor pago e da data de vencimento. */
    public function refreshStatus(): void
    {
        if ($this->status === 'anulada') {
            return;
        }

        $balance = round((float) $this->total_amount - (float) $this->paid_amount, 2);
        $this->balance = max(0.0, $balance);

        if ($balance <= 0) {
            $this->status = 'paga';
        } elseif ($this->due_date && $this->due_date->lt(today())) {
            $this->status = 'vencida';
        } elseif ((float) $this->paid_amount > 0) {
            $this->status = 'parcial';
        } else {
            $this->status = 'pendente';
        }
    }

    /** Passa a "vencida" as facturas por pagar cuja data limite já passou. */
    public static function markOverdue(): int
    {
        return static::whereIn('status', ['pendente', 'parcial'])
            ->where('balance', '>', 0)
            ->whereDate('due_date', '<', today())
            ->update(['status' => 'vencida']);
    }
}
