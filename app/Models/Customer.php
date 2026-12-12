<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Customer extends Model
{
    protected $fillable = [
        'full_name', 'document_type', 'document_number', 'nuit',
        'phone', 'alternate_phone', 'email',
        'province', 'district', 'neighborhood', 'quarter', 'address',
        'status',
    ];

    public function connections(): HasMany
    {
        return $this->hasMany(WaterConnection::class);
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    /** Pesquisa por nome, código, NUIT, documento ou telefone. */
    public function scopeSearch(Builder $query, string $term): Builder
    {
        $like = '%' . $term . '%';

        return $query->where(function (Builder $q) use ($like) {
            $q->where('full_name', 'like', $like)
                ->orWhere('customer_code', 'like', $like)
                ->orWhere('nuit', 'like', $like)
                ->orWhere('document_number', 'like', $like)
                ->orWhere('phone', 'like', $like)
                ->orWhere('alternate_phone', 'like', $like);
        });
    }
}
