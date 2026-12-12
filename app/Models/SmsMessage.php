<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SmsMessage extends Model
{
    public const STATUSES = [
        'pendente' => 'Pendente',
        'enviado'  => 'Enviado',
        'simulado' => 'Simulado (não enviado)',
        'falhou'   => 'Falhou',
    ];

    protected $guarded = [];

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }
}
