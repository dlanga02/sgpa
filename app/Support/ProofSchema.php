<?php

namespace App\Support;

/** Esquema JSON que a IA tem de seguir ao ler um comprovativo ou SMS. */
class ProofSchema
{
    private static function party(): array
    {
        return [
            'type'                 => 'object',
            'additionalProperties' => false,
            'required'             => ['name', 'phone', 'account'],
            'properties'           => [
                'name'    => ['type' => ['string', 'null']],
                'phone'   => ['type' => ['string', 'null']],
                'account' => ['type' => ['string', 'null'], 'description' => 'Conta ou NIB, mesmo que mascarado'],
            ],
        ];
    }

    public static function schema(): array
    {
        return [
            'type'                 => 'object',
            'additionalProperties' => false,
            'required'             => ['is_payment_proof', 'document_type', 'provider', 'status', 'transaction_id', 'amount',
                'currency', 'paid_at', 'sender', 'receiver', 'invoice_reference', 'customer_code', 'narrative', 'confidence', 'issues'],
            'properties'           => [
                'is_payment_proof'  => ['type' => 'boolean', 'description' => 'false se o documento não for um comprovativo ou SMS de pagamento'],
                'document_type'     => ['type' => 'string', 'enum' => ['comprovativo_transferencia', 'mpesa', 'emola', 'outra_carteira', 'sms', 'extracto', 'outro']],
                'provider'          => ['type' => ['string', 'null'], 'description' => 'Banco ou operador, como aparece no documento'],
                'status'            => ['type' => 'string', 'enum' => ['concluida', 'pendente', 'falhada', 'desconhecido']],
                'transaction_id'    => ['type' => ['string', 'null'], 'description' => 'Código da transacção, exactamente como escrito'],
                'amount'            => ['type' => ['number', 'null'], 'description' => 'Valor pago, como número, sem separadores de milhares'],
                'currency'          => ['type' => ['string', 'null'], 'description' => 'MZN quando o valor está em MT ou meticais'],
                'paid_at'           => ['type' => ['string', 'null'], 'description' => 'Data e hora em ISO 8601, ou null se não constar'],
                'sender'            => self::party(),
                'receiver'          => self::party(),
                'invoice_reference' => ['type' => ['string', 'null'], 'description' => 'N.º da factura (FT-AAAA-NNNNNN) se constar na mensagem ou descrição'],
                'customer_code'     => ['type' => ['string', 'null'], 'description' => 'Código do consumidor (CLI-NNNNNN) se constar'],
                'narrative'         => ['type' => ['string', 'null'], 'description' => 'Descrição ou nota escrita pelo pagador'],
                'confidence'        => [
                    'type'                 => 'object',
                    'additionalProperties' => false,
                    'required'             => ['overall', 'amount', 'transaction_id'],
                    'properties'           => [
                        'overall'        => ['type' => 'number', 'description' => 'De 0 a 1'],
                        'amount'         => ['type' => 'number', 'description' => 'De 0 a 1'],
                        'transaction_id' => ['type' => 'number', 'description' => 'De 0 a 1'],
                    ],
                ],
                'issues'            => ['type' => 'array', 'items' => ['type' => 'string'], 'description' => 'Problemas: imagem cortada, valor ilegível, texto ambíguo'],
            ],
        ];
    }
}
