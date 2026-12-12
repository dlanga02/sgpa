<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Complaint extends Model
{
    public const TYPES = [
        'falta_agua'         => 'Falta de água',
        'factura_incorrecta' => 'Factura incorrecta',
        'fuga'               => 'Fuga ou rotura',
        'contador'           => 'Problema no contador',
        'qualidade'          => 'Qualidade da água',
        'atendimento'        => 'Atendimento',
        'outro'              => 'Outro assunto',
    ];

    public const STATUSES = [
        'aberta'     => 'Aberta',
        'em_analise' => 'Em análise',
        'resolvida'  => 'Resolvida',
        'rejeitada'  => 'Rejeitada',
        'encerrada'  => 'Encerrada',
    ];

    /** Estados que fecham a reclamação e exigem uma resolução escrita. */
    public const CLOSING = ['resolvida', 'rejeitada', 'encerrada'];

    protected $guarded = [];

    protected $casts = ['closed_at' => 'datetime'];

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function connection(): BelongsTo
    {
        return $this->belongsTo(WaterConnection::class, 'connection_id');
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
