<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\Setting;
use App\Models\SmsMessage;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Envio de SMS aos consumidores. Nunca interrompe o fluxo principal: se falhar, regista o erro.
 */
class SmsService
{
    public function sendToCustomer(?Customer $customer, string $message, ?string $relatedType = null, ?int $relatedId = null): ?SmsMessage
    {
        if (! $customer || ! (int) Setting::get('sms.enabled', 1)) {
            return null;
        }

        $phone = $this->normalizePhone($customer->phone) ?? $this->normalizePhone($customer->alternate_phone);

        if (! $phone) {
            Log::info("SMS não enviado: o consumidor {$customer->customer_code} não tem telefone válido.");

            return null;
        }

        $driver = (string) config('sgpa.sms.driver', 'log');

        $sms = SmsMessage::create([
            'customer_id'  => $customer->id,
            'phone'        => $phone,
            'body'         => $this->plain($message),
            'status'       => 'pendente',
            'driver'       => $driver,
            'related_type' => $relatedType,
            'related_id'   => $relatedId,
        ]);

        try {
            $driver === 'http' ? $this->viaHttp($sms) : $this->simulate($sms);
        } catch (\Throwable $e) {
            $sms->update(['status' => 'falhou', 'response' => mb_substr($e->getMessage(), 0, 500)]);
            Log::warning('Falha ao enviar SMS: ' . $e->getMessage());
        }

        return $sms->fresh();
    }

    /** Números moçambicanos: 9 dígitos começados por 8, guardados com o indicativo 258. */
    public function normalizePhone(?string $value): ?string
    {
        $d = preg_replace('/\D+/', '', (string) $value);

        if (str_starts_with($d, '00258')) {
            $d = substr($d, 5);
        } elseif (str_starts_with($d, '258') && strlen($d) === 12) {
            $d = substr($d, 3);
        }

        return preg_match('/^8\d{8}$/', $d) ? '258' . $d : null;
    }

    /** Sem acentos, para a mensagem caber em menos SMS. */
    public function plain(string $text): string
    {
        $map = [
            'á' => 'a', 'à' => 'a', 'â' => 'a', 'ã' => 'a', 'ä' => 'a', 'Á' => 'A', 'À' => 'A', 'Â' => 'A', 'Ã' => 'A',
            'é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e', 'É' => 'E', 'Ê' => 'E',
            'í' => 'i', 'ì' => 'i', 'î' => 'i', 'ï' => 'i', 'Í' => 'I',
            'ó' => 'o', 'ò' => 'o', 'ô' => 'o', 'õ' => 'o', 'ö' => 'o', 'Ó' => 'O', 'Ô' => 'O', 'Õ' => 'O',
            'ú' => 'u', 'ù' => 'u', 'û' => 'u', 'ü' => 'u', 'Ú' => 'U', 'ç' => 'c', 'Ç' => 'C',
            '’' => "'", '“' => '"', '”' => '"', '–' => '-', '—' => '-', '·' => '-', '…' => '...',
        ];

        return mb_substr(strtr($text, $map), 0, 300);
    }

    private function simulate(SmsMessage $sms): void
    {
        Log::info("SMS simulado para {$sms->phone}: {$sms->body}");
        $sms->update(['status' => 'simulado', 'response' => 'Serviço de SMS não configurado: a mensagem foi só registada.']);
    }

    /** Envio genérico por HTTP. Ajuste os campos ao serviço de SMS que escolher. */
    private function viaHttp(SmsMessage $sms): void
    {
        $url = config('sgpa.sms.url');

        if (! $url) {
            throw new \RuntimeException('SMS_GATEWAY_URL não está configurado no .env.');
        }

        $response = Http::withToken((string) config('sgpa.sms.token'))
            ->acceptJson()
            ->timeout(15)
            ->post($url, [
                'to'      => $sms->phone,
                'message' => $sms->body,
                'from'    => config('sgpa.sms.sender'),
            ]);

        $sms->update([
            'status'   => $response->successful() ? 'enviado' : 'falhou',
            'response' => mb_substr($response->status() . ' ' . $response->body(), 0, 500),
        ]);
    }
}
