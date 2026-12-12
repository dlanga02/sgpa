<?php

namespace App\Services;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class AuditService
{
    private const HIDDEN = ['password', 'password_confirmation', 'remember_token'];

    /**
     * Regista uma operação na tabela audit_logs.
     * Nunca interrompe o fluxo principal se o registo falhar.
     */
    public static function log(string $action, ?Model $entity = null, array $old = [], array $new = []): void
    {
        try {
            AuditLog::create([
                'user_id'    => Auth::id(),
                'action'     => $action,
                'entity'     => $entity ? class_basename($entity) : null,
                'entity_id'  => $entity?->getKey(),
                'old_values' => $old ? Arr::except($old, self::HIDDEN) : null,
                'new_values' => $new ? Arr::except($new, self::HIDDEN) : null,
                'ip_address' => request()?->ip(),
                'created_at' => now(),
            ]);
        } catch (\Throwable $e) {
            Log::warning('Falha ao registar auditoria: ' . $e->getMessage());
        }
    }
}
