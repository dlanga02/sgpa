<?php

namespace App\Support;

use Carbon\Carbon;

/** Regras puras (sem base de dados) usadas na validação de comprovativos. */
class ProofRules
{
    public static function digits(?string $value): string
    {
        return preg_replace('/\D+/', '', (string) $value);
    }

    /** Chave de comparação de telefones: os últimos 9 dígitos, sem indicativo do país. */
    public static function phoneKey(?string $value): string
    {
        $d = self::digits($value);

        if (str_starts_with($d, '00258')) {
            $d = substr($d, 5);
        } elseif (str_starts_with($d, '258') && strlen($d) > 9) {
            $d = substr($d, 3);
        }

        return strlen($d) >= 9 ? substr($d, -9) : $d;
    }

    /** Primeiro n.º de factura (FT-AAAA-NNNNNN) encontrado nos textos. */
    public static function invoiceRef(?string ...$texts): ?string
    {
        foreach ($texts as $text) {
            if ($text && preg_match('/FT[-\s]?(\d{4})[-\s]?(\d{6})/i', $text, $m)) {
                return 'FT-' . $m[1] . '-' . $m[2];
            }
        }

        return null;
    }

    /** Primeiro código de consumidor (CLI-NNNNNN) encontrado nos textos. */
    public static function customerCode(?string ...$texts): ?string
    {
        foreach ($texts as $text) {
            if ($text && preg_match('/CLI[-\s]?(\d{6})/i', $text, $m)) {
                return 'CLI-' . $m[1];
            }
        }

        return null;
    }

    /**
     * Compara o destino lido no documento com os números e contas da entidade.
     *
     * @param  array<int, string|null>  $candidates  telefone e conta lidos
     * @param  array<int, string>  $targets  números e contas da entidade (só dígitos)
     * @return string 'exacto' | 'parcial' | 'nao' | 'desconhecido'
     */
    public static function receiverMatch(array $candidates, array $targets): string
    {
        $targets = array_values(array_filter(array_map([self::class, 'digits'], $targets), fn ($t) => strlen($t) >= 6));
        $best    = 'desconhecido';
        $rank    = ['desconhecido' => 0, 'nao' => 1, 'parcial' => 2, 'exacto' => 3];

        foreach ($candidates as $cand) {
            $cand = trim((string) $cand);
            if ($cand === '') {
                continue;
            }

            $result = 'nao';

            // número mascarado, por exemplo 84*****23
            if (preg_match('/[*xX•]/u', $cand)) {
                $parts  = preg_split('/[*xX•\s]+/u', $cand);
                $prefix = self::digits($parts[0] ?? '');
                $suffix = self::digits(end($parts) ?: '');

                if (strlen($prefix) + strlen($suffix) >= 4) {
                    foreach ($targets as $t) {
                        $tk = strlen($t) <= 12 ? self::phoneKey($t) : $t;
                        if (($prefix === '' || str_starts_with($tk, $prefix) || str_starts_with($t, $prefix))
                            && ($suffix === '' || str_ends_with($tk, $suffix))) {
                            $result = 'parcial';
                            break;
                        }
                    }
                }
            } else {
                $d = self::digits($cand);

                if (strlen($d) < 4) {
                    continue;
                }

                foreach ($targets as $t) {
                    $phoneLike = strlen($d) <= 12 && strlen($t) <= 12;

                    if ($d === $t
                        || ($phoneLike && self::phoneKey($d) === self::phoneKey($t))
                        || (strlen($d) >= 8 && (str_ends_with($t, $d) || str_ends_with($d, $t)))) {
                        $result = 'exacto';
                        break;
                    }

                    if (strlen($d) < 8 && str_ends_with($t, $d)) {
                        $result = 'parcial';
                    }
                }
            }

            if ($rank[$result] > $rank[$best]) {
                $best = $result;
            }
        }

        return $best;
    }

    /** Texto em minúsculas, sem acentos nem símbolos, para comparar nomes. */
    public static function norm(?string $value): string
    {
        $map = [
            'á' => 'a', 'à' => 'a', 'â' => 'a', 'ã' => 'a', 'ä' => 'a',
            'é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e',
            'í' => 'i', 'ì' => 'i', 'î' => 'i', 'ï' => 'i',
            'ó' => 'o', 'ò' => 'o', 'ô' => 'o', 'õ' => 'o', 'ö' => 'o',
            'ú' => 'u', 'ù' => 'u', 'û' => 'u', 'ü' => 'u', 'ç' => 'c',
        ];

        return preg_replace('/[^a-z0-9]/', '', strtr(mb_strtolower((string) $value), $map));
    }

    /** Método de pagamento mais provável, a partir do operador e do tipo de documento. */
    public static function suggestMethod(array $methods, ?string $provider, ?string $type): string
    {
        $hay = self::norm($provider) . ' ' . self::norm($type);

        foreach ($methods as $m) {
            $n = self::norm($m);
            if ($n !== '' && $n !== 'numerario' && str_contains($hay, $n)) {
                return $m;
            }
        }

        if (in_array($type, ['comprovativo_transferencia', 'extracto'], true)) {
            foreach ($methods as $m) {
                if (str_contains(self::norm($m), 'transfer')) {
                    return $m;
                }
            }
        }

        foreach ($methods as $m) {
            if (self::norm($m) !== 'numerario') {
                return $m;
            }
        }

        return $methods[0] ?? 'Numerário';
    }

    /** Palavras do nome, sem acentos, partículas nem letras soltas. */
    public static function nameTokens(?string $name): array
    {
        $map = [
            'á' => 'a', 'à' => 'a', 'â' => 'a', 'ã' => 'a', 'ä' => 'a', 'é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e',
            'í' => 'i', 'ì' => 'i', 'î' => 'i', 'ï' => 'i', 'ó' => 'o', 'ò' => 'o', 'ô' => 'o', 'õ' => 'o', 'ö' => 'o',
            'ú' => 'u', 'ù' => 'u', 'û' => 'u', 'ü' => 'u', 'ç' => 'c',
        ];

        $clean = preg_replace('/[^a-z0-9]+/', ' ', strtr(mb_strtolower((string) $name), $map));
        $skip  = ['de', 'da', 'do', 'dos', 'das', 'e'];

        return array_values(array_unique(array_filter(
            explode(' ', trim($clean)),
            fn ($w) => strlen($w) >= 2 && ! in_array($w, $skip, true)
        )));
    }

    /**
     * Compara dois nomes pelo conjunto de palavras, tolerando um erro de escrita nas palavras compridas.
     *
     * @return array{0: float, 1: int} [fracção das palavras do nome mais curto que aparecem no outro, n.º de palavras iguais]
     */
    public static function nameScore(?string $a, ?string $b): array
    {
        $ta = self::nameTokens($a);
        $tb = self::nameTokens($b);

        if (! $ta || ! $tb) {
            return [0.0, 0];
        }

        [$small, $large] = count($ta) <= count($tb) ? [$ta, $tb] : [$tb, $ta];
        $matched = 0;

        foreach ($small as $w) {
            foreach ($large as $u) {
                if ($w === $u || (min(strlen($w), strlen($u)) >= 5 && levenshtein($w, $u) <= 1)) {
                    $matched++;
                    break;
                }
            }
        }

        return [round($matched / count($small), 2), $matched];
    }

    public static function parseDate(?string $value): ?Carbon
    {
        if (! $value) {
            return null;
        }

        try {
            return Carbon::parse($value);
        } catch (\Throwable $e) {
            return null;
        }
    }
}
