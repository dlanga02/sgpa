<?php

namespace App\Services;

use App\Models\CustomerNotification;
use Illuminate\Support\Facades\Log;

/**
 * Notificações ao consumidor. Hoje ficam disponíveis no portal; o envio por
 * SMS, email ou WhatsApp exige um fornecedor externo e liga-se aqui mais tarde.
 */
class NotificationService
{
    public static function notify(?int $customerId, string $type, string $title, string $message = '', array $data = [], string $channel = 'portal'): void
    {
        try {
            CustomerNotification::create([
                'customer_id' => $customerId,
                'type'        => $type,
                'title'       => $title,
                'message'     => $message,
                'channel'     => $channel,
                'data'        => $data ?: null,
            ]);
        } catch (\Throwable $e) {
            Log::warning('Falha ao criar notificação: ' . $e->getMessage());
        }
    }
}
