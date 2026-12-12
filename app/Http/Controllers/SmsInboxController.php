<?php

namespace App\Http\Controllers;

use App\Exceptions\ProofException;
use App\Services\ProofService;
use Illuminate\Http\Request;

/**
 * Entrada dos SMS da entidade. Um telemóvel da entidade reencaminha para aqui cada SMS de
 * recebimento (M-Pesa, e-Mola...). O acesso é protegido por um código secreto no cabeçalho.
 */
class SmsInboxController extends Controller
{
    public function store(Request $request, ProofService $service)
    {
        $secret = (string) config('sgpa.sms_webhook_token');

        if ($secret === '') {
            return response()->json(['error' => 'A recepção de SMS está desligada (falta SMS_WEBHOOK_TOKEN no .env).'], 503);
        }

        $given = (string) ($request->header('X-Webhook-Token') ?: $request->bearerToken());

        if (! hash_equals($secret, $given)) {
            return response()->json(['error' => 'Não autorizado.'], 401);
        }

        $text = trim((string) ($request->input('message') ?? $request->input('text') ?? $request->input('body')));

        if ($text === '' || mb_strlen($text) > 1000) {
            return response()->json(['error' => 'Mensagem em falta ou demasiado longa.'], 422);
        }

        try {
            $proof = $service->submit(null, $text, null, null, 'sms_entidade');
        } catch (ProofException $e) {
            // O mesmo SMS reenviado não cria nada de novo, e o telemóvel não precisa de repetir.
            return response()->json(['duplicate' => true, 'message' => $e->getMessage()], 200);
        }

        $payment = $service->autoDecide($proof);

        return response()->json([
            'id'            => $proof->id,
            'status'        => $proof->fresh()->status,
            'auto_approved' => (bool) $payment,
        ], 201);
    }
}
