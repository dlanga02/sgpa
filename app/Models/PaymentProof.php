<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PaymentProof extends Model
{
    public const STATUSES = [
        'recebido'  => 'Recebido',
        'lido'      => 'Lido pela IA',
        'falhou'    => 'Leitura falhou',
        'aprovado'  => 'Aprovado',
        'rejeitado' => 'Rejeitado',
    ];

    protected $guarded = [];

    protected $casts = [
        'extracted'   => 'array',
        'data'        => 'array',
        'issues'      => 'array',
        'reviewed_at' => 'datetime',
    ];

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function matchedCustomer(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'matched_customer_id');
    }

    public function matchedInvoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class, 'matched_invoice_id');
    }

    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }

    public function submitter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitted_by');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function isOpen(): bool
    {
        return in_array($this->status, ['recebido', 'lido', 'falhou'], true);
    }

    /** Há erros bloqueantes na última análise? */
    public function hasBlocking(): bool
    {
        return collect($this->issues ?? [])->contains(fn ($i) => ($i['level'] ?? '') === 'erro');
    }
}
