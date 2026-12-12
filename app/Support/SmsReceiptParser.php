<?php

namespace App\Support;

/**
 * Lê, por regra fixa e sem IA, os SMS de carteira móvel com formato conhecido.
 * Devolve os dados no mesmo esquema que a IA usa, ou null se o formato não for conhecido.
 */
class SmsReceiptParser
{
    /** @return array<string, mixed>|null */
    public static function parse(?string $text): ?array
    {
        $t = trim(preg_replace('/\s+/u', ' ', (string) $text));

        if ($t === '') {
            return null;
        }

        return self::received($t) ?? self::sent($t);
    }

    /**
     * SMS de quem recebe (o da entidade), por exemplo:
     * ID da transacao: PP261210.1430.B98765. Recebeste 500.00MT de 860000111 - MARIA LANGA.
     * Conteudo: FT-2026-000120. Novo saldo: 2,000.00MT. Data: 10/12/2026 14:30:05.
     */
    private static function received(string $t): ?array
    {
        $re = '/ID\s+da\s+transa[cç][aã]o:\s*(?<tx>\S+)\s+Recebeste\s+(?<amount>\d[\d.,\s]*?)\s*(?:MT|MZN|Mts?)\b\s+de\s+(?<phone>[+\d][\d\s+*xX]*?)\s*-\s*(?<name>.+?)\.\s*Conte[uú]do:\s*(?<content>.*?)\s*\.?\s*'
            . '(?:Novo\s+saldo:\s*(?<balance>\d[\d.,\s]*?)\s*(?:MT|MZN|Mts?)\b\.?\s*)?'
            . '(?:Data:\s*(?<d>\d{1,2})\/(?<m>\d{1,2})\/(?<y>\d{4})\s+(?<H>\d{1,2}):(?<i>\d{2})(?::(?<s>\d{2}))?)?\.?$/iu';

        if (! preg_match($re, $t, $m)) {
            return null;
        }

        return self::build('recebido', $m, [
            'name'  => trim($m['name']),
            'phone' => trim($m['phone']),
        ], ['name' => null, 'phone' => null]);
    }

    /**
     * SMS de quem paga (o do consumidor). Formato suposto, espelho do anterior:
     * ID da transacao: X. Transferiste 500.00MT para 842000000 - NOME. Conteudo: FT-2026-000120. ...
     * Se o formato real for diferente, a regra não o reconhece e a leitura passa à IA.
     */
    private static function sent(string $t): ?array
    {
        $re = '/ID\s+da\s+transa[cç][aã]o:\s*(?<tx>\S+)\s+Transferiste\s+(?<amount>\d[\d.,\s]*?)\s*(?:MT|MZN|Mts?)\b\s+para\s+(?<phone>[+\d][\d\s+*xX]*?)\s*-\s*(?<name>.+?)\.\s*Conte[uú]do:\s*(?<content>.*?)\s*\.?\s*'
            . '(?:Novo\s+saldo:\s*(?<balance>\d[\d.,\s]*?)\s*(?:MT|MZN|Mts?)\b\.?\s*)?'
            . '(?:Data:\s*(?<d>\d{1,2})\/(?<m>\d{1,2})\/(?<y>\d{4})\s+(?<H>\d{1,2}):(?<i>\d{2})(?::(?<s>\d{2}))?)?\.?$/iu';

        if (! preg_match($re, $t, $m)) {
            return null;
        }

        return self::build('enviado', $m, ['name' => null, 'phone' => null], [
            'name'  => trim($m['name']),
            'phone' => trim($m['phone']),
        ]);
    }

    private static function build(string $direction, array $m, array $sender, array $receiver): array
    {
        $content = trim($m['content'] ?? '');

        return [
            'direction'         => $direction,
            'is_payment_proof'  => true,
            'document_type'     => 'sms',
            'provider'          => null,
            'status'            => 'concluida',
            'transaction_id'    => rtrim(trim($m['tx']), '.'),
            'amount'            => self::amount($m['amount']),
            'currency'          => 'MZN',
            'paid_at'           => self::date($m),
            'sender'            => $sender + ['account' => null],
            'receiver'          => $receiver + ['account' => null],
            'invoice_reference' => ProofRules::invoiceRef($content),
            'customer_code'     => ProofRules::customerCode($content),
            'narrative'         => $content !== '' ? $content : null,
            'wallet_balance'    => ! empty($m['balance']) ? self::amount($m['balance']) : null,
            'confidence'        => ['overall' => 0.99, 'amount' => 0.99, 'transaction_id' => 0.99],
            'issues'            => [],
        ];
    }

    /** "500.00", "2,000.00", "1.250,50", "1 250,5" e "1.250" passam todos a número. */
    public static function amount(?string $value): ?float
    {
        $v = preg_replace('/\s+/', '', (string) $value);

        if ($v === '') {
            return null;
        }

        $dot   = strrpos($v, '.');
        $comma = strrpos($v, ',');

        if ($dot !== false && $comma !== false) {
            $decimal = $dot > $comma ? '.' : ',';
            $thousand = $decimal === '.' ? ',' : '.';
            $v = str_replace($thousand, '', $v);
            $v = str_replace($decimal, '.', $v);
        } elseif ($comma !== false) {
            $v = preg_match('/,\d{3}$/', $v) && substr_count($v, ',') >= 1 && ! preg_match('/,\d{2}$/', $v)
                ? str_replace(',', '', $v)
                : str_replace(',', '.', $v);
        } elseif ($dot !== false && preg_match('/^\d{1,3}(\.\d{3})+$/', $v)) {
            $v = str_replace('.', '', $v);
        }

        return is_numeric($v) ? round((float) $v, 2) : null;
    }

    private static function date(array $m): ?string
    {
        if (empty($m['d'])) {
            return null;
        }

        [$d, $mo, $y] = [(int) $m['d'], (int) $m['m'], (int) $m['y']];
        [$h, $i, $s]  = [(int) ($m['H'] ?? 0), (int) ($m['i'] ?? 0), (int) ($m['s'] ?? 0)];

        if (! checkdate($mo, $d, $y) || $h > 23 || $i > 59 || $s > 59) {
            return null;
        }

        return sprintf('%04d-%02d-%02dT%02d:%02d:%02d', $y, $mo, $d, $h, $i, $s);
    }
}
