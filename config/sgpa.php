<?php

return [
    /*
    | Leitura de comprovativos por IA (API da Anthropic).
    | A chave fica no ficheiro .env (ANTHROPIC_API_KEY) e nunca na base de dados.
    */
    'anthropic_key'     => env('ANTHROPIC_API_KEY'),
    'anthropic_url'     => env('ANTHROPIC_API_URL', 'https://api.anthropic.com/v1/messages'),
    'anthropic_version' => env('ANTHROPIC_API_VERSION', '2023-06-01'),

    /*
    | Entrada de SMS da entidade: o telemóvel da entidade reencaminha os SMS de recebimento
    | para POST /api/sms/entrada, com a cabeçalho X-Webhook-Token igual a este valor.
    | Sem token definido, a entrada fica desligada.
    */
    'sms_webhook_token' => env('SMS_WEBHOOK_TOKEN'),

    /*
    | Envio de SMS de confirmação aos consumidores.
    | 'log'  = simula: grava a mensagem na tabela de SMS sem enviar nada (por defeito)
    | 'http' = envia por um serviço de SMS, com um pedido POST JSON {to, message, from}
    */
    'sms' => [
        'driver' => env('SMS_DRIVER', 'log'),
        'url'    => env('SMS_GATEWAY_URL'),
        'token'  => env('SMS_GATEWAY_TOKEN'),
        'sender' => env('SMS_SENDER'),
    ],
];
