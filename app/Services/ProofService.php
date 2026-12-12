<?php

namespace App\Services;

use App\Exceptions\ProofException;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\PaymentProof;
use App\Models\Setting;
use App\Models\User;
use App\Support\ProofRules;
use App\Support\SmsReceiptParser;
use App\Exceptions\PaymentException;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

/**
 * Fluxo dos comprovativos: receber, ler com IA, validar com regras fixas e,
 * só depois de uma pessoa aprovar, registar o pagamento.
 */
class ProofService
{
    public function __construct(
        private ProofExtractionService $ai,
        private PaymentService $payments,
        private SmsService $sms
    ) {
    }

    public function submit(?UploadedFile $file, ?string $text, ?Customer $customer, ?User $by, string $source, ?string $note = null): PaymentProof
    {
        $text = $text !== null ? trim($text) : null;

        if (! $file && ! $text) {
            throw new ProofException('Anexe o comprovativo ou cole o texto do SMS.');
        }

        if ($file) {
            $hash = hash_file('sha256', $file->getRealPath());
            $mime = (string) $file->getMimeType();
            $type = $mime === 'application/pdf' ? 'pdf' : 'image';
        } else {
            $hash = hash('sha256', preg_replace('/\s+/', ' ', mb_strtolower($text)));
            $type = 'text';
        }

        $existing = PaymentProof::where('file_hash', $hash)->whereIn('status', ['recebido', 'lido', 'falhou', 'aprovado'])->first();

        if ($existing) {
            throw new ProofException("Este comprovativo já foi submetido (n.º {$existing->id}) e não pode ser enviado outra vez.");
        }

        $proof = PaymentProof::create([
            'source'        => $source,
            'submitted_by'  => $by?->id,
            'customer_id'   => $customer?->id,
            'input_type'    => $type,
            'file_path'     => $file?->store('proofs', 'local'),
            'original_name' => $file?->getClientOriginalName(),
            'file_hash'     => $hash,
            'raw_text'      => $file ? null : $text,
            'note'          => $note,
            'status'        => 'recebido',
        ]);

        AuditService::log('comprovativo.recebido', $proof, [], $proof->only(['source', 'input_type', 'customer_id']));

        $this->read($proof);

        return $proof->fresh();
    }

    /** Lê o comprovativo: primeiro por regra fixa (SMS de formato conhecido) e, se não der, com a IA. */
    public function read(PaymentProof $proof): PaymentProof
    {
        $trusted = $proof->source === 'sms_entidade';
        $parsed  = $proof->input_type === 'text' ? SmsReceiptParser::parse($proof->raw_text) : null;

        if ($parsed) {
            $flat                       = ProofExtractionService::flatten($parsed);
            $flat['direction']          = $parsed['direction'] ?? null;
            $flat['wallet_balance']     = $parsed['wallet_balance'] ?? null;
            $flat['parsed_by']          = 'regra';
            $flat['received_by_entity'] = $trusted;

            $proof->update([
                'status'           => 'lido',
                'extracted'        => $parsed,
                'data'             => $flat,
                'model'            => 'regra fixa (sem IA)',
                'extraction_error' => null,
                'transaction_id'   => $flat['transaction_id'],
            ]);
        } elseif (! (int) Setting::get('proofs.ai_enabled', 1)) {
            $proof->update(['status' => 'falhou', 'extraction_error' => 'O formato não é conhecido e a leitura por IA está desligada nas Configurações. Preencha os dados à mão.']);
        } else {
            try {
                $extracted = $this->ai->extract($proof);
                $flat      = ProofExtractionService::flatten($extracted);

                $flat['received_by_entity'] = $trusted;

                $proof->update([
                    'status'           => 'lido',
                    'extracted'        => $extracted,
                    'data'             => $flat,
                    'model'            => (string) Setting::get('proofs.model'),
                    'extraction_error' => null,
                    'transaction_id'   => $flat['transaction_id'],
                ]);
            } catch (ProofException $e) {
                $proof->update(['status' => 'falhou', 'extraction_error' => $e->getMessage()]);
                AuditService::log('comprovativo.leitura_falhou', $proof, [], ['erro' => $e->getMessage()]);
            }
        }

        $this->analyse($proof->fresh());

        return $proof->fresh();
    }

    /**
     * Aplica as regras fixas aos dados (lidos ou corrigidos) e guarda o resultado.
     *
     * @return array{issues: array<int, array{level: string, message: string}>, customer: ?Customer, invoice: ?Invoice, blocking: bool, exact: bool, name_ok: bool}
     */
    public function analyse(PaymentProof $proof): array
    {
        $d      = $proof->data ?? [];
        $issues = [];
        $add    = function (string $level, string $message) use (&$issues) {
            $issues[] = ['level' => $level, 'message' => $message];
        };

        foreach ((array) ($d['issues_ai'] ?? []) as $problem) {
            $add('aviso', 'A IA assinalou: ' . $problem);
        }

        if (($d['is_payment_proof'] ?? true) === false) {
            $add('erro', 'O documento não parece ser um comprovativo ou SMS de pagamento.');
        }

        match ($d['status'] ?? null) {
            'falhada'      => $add('erro', 'A transacção aparece como falhada.'),
            'pendente'     => $add('erro', 'A transacção ainda está pendente, não concluída.'),
            'desconhecido' => $add('aviso', 'Não se percebe se a transacção foi concluída: confirme no documento.'),
            default        => null,
        };

        // Valor e moeda
        $amount = isset($d['amount']) && $d['amount'] !== '' ? (float) $d['amount'] : null;
        if ($amount === null || $amount <= 0) {
            $add('erro', 'Falta o valor pago, ou é inválido.');
        }

        $currency = strtoupper(trim((string) ($d['currency'] ?? '')));
        if ($currency === '') {
            $add('aviso', 'A moeda não consta no documento: assume-se meticais.');
        } elseif (! in_array($currency, ['MZN', 'MT', 'MTN'], true)) {
            $add('erro', "A moeda do documento é {$currency}, e só se aceitam meticais.");
        }

        // Código da transacção e duplicados
        $tx = trim((string) ($d['transaction_id'] ?? ''));
        if ($tx === '') {
            $add('erro', 'Falta o código da transacção, que é a referência única do pagamento.');
        } else {
            if ($dup = Payment::where('transaction_reference', $tx)->first()) {
                $add('erro', "O código {$tx} já foi usado no pagamento {$dup->payment_number}. Transacção duplicada.");
            }

            foreach (PaymentProof::where('id', '!=', $proof->id)->where('transaction_id', $tx)->whereIn('status', ['recebido', 'lido', 'falhou', 'aprovado'])->get() as $other) {
                $add($other->status === 'aprovado' ? 'erro' : 'aviso',
                    "O código {$tx} já consta no comprovativo n.º {$other->id} (" . (PaymentProof::STATUSES[$other->status] ?? $other->status) . ').');
            }
        }

        // Data
        $when = ProofRules::parseDate($d['paid_at'] ?? null);
        if (! $when) {
            $add('aviso', 'A data e hora da transacção não constam ou não se percebem.');
        } elseif ($when->gt(now()->addDay())) {
            $add('erro', 'A data da transacção é futura.');
        } elseif ($when->lt(now()->subDays((int) Setting::get('proofs.max_age_days', 30)))) {
            $add('aviso', 'O comprovativo tem mais de ' . (int) Setting::get('proofs.max_age_days', 30) . ' dias.');
        }

        // Destino: tem de ser da entidade
        $targets = array_filter(array_map('trim', explode(',', (string) Setting::get('proofs.receivers', ''))));

        if (! empty($d['received_by_entity'])) {
            $add('info', 'SMS recebido no telemóvel da entidade: o destino é da entidade.');
        } else {
            if (($d['direction'] ?? null) === 'recebido') {
                $add('aviso', 'Este texto está no formato de quem recebe o dinheiro («Recebeste…»). Um consumidor normalmente não tem esta mensagem: confirme a origem antes de aprovar.');
            }

            if (! $targets) {
                $add('aviso', 'Os números e contas da entidade não estão configurados, por isso o destino não foi verificado. Configure-os em Configurações.');
            } else {
                $match = ProofRules::receiverMatch([$d['receiver_phone'] ?? null, $d['receiver_account'] ?? null], $targets);

                match ($match) {
                    'nao'          => $add('erro', 'O destino do pagamento não é um número ou conta da entidade.'),
                    'parcial'      => $add('aviso', 'O destino está parcialmente mascarado: confirme no documento que é da entidade.'),
                    'desconhecido' => $add('aviso', 'O destino não aparece no documento: confirme que o pagamento foi para a entidade.'),
                    default        => null,
                };
            }
        }

        // Consumidor e factura
        $exact    = false;
        $nameOk   = false;
        $customer = null;
        $invoice  = null;
        $ref      = ProofRules::invoiceRef($d['invoice_reference'] ?? null, $d['narrative'] ?? null, $proof->raw_text, $proof->note);

        if ($ref) {
            $invoice = Invoice::where('invoice_number', $ref)->first();
            if (! $invoice) {
                $add('aviso', "A factura {$ref} não existe no sistema.");
            }
        }

        if (! empty($d['customer_id'])) {
            $customer = Customer::find($d['customer_id']);
        }
        $customer ??= $invoice?->customer;

        if (! $customer && ($code = ProofRules::customerCode($d['customer_code'] ?? null, $d['narrative'] ?? null, $proof->raw_text, $proof->note))) {
            $customer = Customer::where('customer_code', $code)->first();
        }

        $customer ??= $proof->customer_id ? Customer::find($proof->customer_id) : null;

        if (! $customer) {
            $key = ProofRules::phoneKey($d['sender_phone'] ?? null);

            if (strlen($key) === 9) {
                $found = Customer::where('phone', 'like', '%' . $key)->orWhere('alternate_phone', 'like', '%' . $key)->limit(3)->get();

                if ($found->count() === 1) {
                    $customer = $found->first();
                    $add('aviso', 'Consumidor sugerido pelo telefone do remetente: confirme que é o pagador.');
                } elseif ($found->count() > 1) {
                    $add('aviso', 'Vários consumidores têm o telefone do remetente: escolha o certo.');
                }
            }
        }

        if (! $customer) {
            $add('erro', 'Não foi possível identificar o consumidor. Escolha-o.');
        }

        if ($invoice && $customer && $invoice->customer_id !== $customer->id) {
            $add('erro', "A factura {$invoice->invoice_number} pertence a outro consumidor.");
        }

        if ($invoice) {
            if ($invoice->status === 'anulada') {
                $add('erro', "A factura {$invoice->invoice_number} está anulada.");
            } elseif ($invoice->status === 'paga') {
                $add('erro', "A factura {$invoice->invoice_number} já está paga.");
            } elseif ($amount !== null && $amount > 0) {
                $balance = (float) $invoice->balance;

                if (abs($amount - $balance) < 0.005) {
                    $exact = true;
                    $add('info', 'O valor corresponde exactamente ao saldo da factura.');
                } elseif ($amount < $balance) {
                    $add('aviso', 'O valor é inferior ao saldo da factura (' . number_format($balance, 2, ',', ' ') . ' MT): fica pagamento parcial.');
                } else {
                    $add('aviso', 'O valor excede o saldo da factura (' . number_format($balance, 2, ',', ' ') . ' MT): o excedente fica como pagamento antecipado.');
                }
            }
        } elseif ($customer) {
            $add('info', 'Sem factura indicada: o valor será aplicado às facturas mais antigas.');
        }

        if ($customer && ! empty($d['sender_name']) && ($d['direction'] ?? 'recebido') !== 'enviado') {
            [$score, $words] = ProofRules::nameScore($customer->full_name, $d['sender_name']);

            if ($score >= 1.0 && $words >= 2) {
                $nameOk = true;
                $add('info', "O nome do pagador ({$d['sender_name']}) coincide com o do consumidor.");
            } elseif ($score >= 1.0) {
                $add('aviso', "Só uma palavra do nome do pagador ({$d['sender_name']}) coincide com o consumidor ({$customer->full_name}): confirme.");
            } elseif ($score >= 0.5) {
                $add('aviso', "O nome do pagador ({$d['sender_name']}) só coincide em parte com o do consumidor ({$customer->full_name}).");
            } else {
                $add('aviso', "O nome do pagador ({$d['sender_name']}) é diferente do consumidor ({$customer->full_name}): pode ter pago outra pessoa.");
            }
        }

        if ($customer && ! empty($d['sender_phone'])) {
            $sender = ProofRules::phoneKey($d['sender_phone']);
            $known  = array_filter([ProofRules::phoneKey($customer->phone), ProofRules::phoneKey($customer->alternate_phone)]);

            if ($sender !== '' && $known && ! in_array($sender, $known, true)) {
                $add('aviso', 'O telefone do remetente não coincide com os do consumidor (pode ter pago outra pessoa).');
            }
        }

        // Confiança da leitura
        if (isset($d['conf_overall']) && (float) $d['conf_overall'] < 0.8) {
            $add('aviso', 'A IA tem pouca confiança na leitura: confira todos os campos com o original.');
        }
        if ((isset($d['conf_amount']) && (float) $d['conf_amount'] < 0.9) || (isset($d['conf_tx']) && (float) $d['conf_tx'] < 0.9)) {
            $add('aviso', 'Confira com cuidado o valor e o código da transacção.');
        }

        $proof->update([
            'issues'              => $issues,
            'matched_customer_id' => $customer?->id,
            'matched_invoice_id'  => $invoice?->id,
            'transaction_id'      => $tx !== '' ? $tx : null,
        ]);

        return [
            'issues'   => $issues,
            'customer' => $customer,
            'invoice'  => $invoice,
            'blocking' => collect($issues)->contains(fn ($i) => $i['level'] === 'erro'),
            'exact'    => $exact,
            'name_ok'  => $nameOk,
        ];
    }

    /** Guarda as correcções do operador e volta a analisar. */
    public function saveCorrections(PaymentProof $proof, array $in): array
    {
        $d = $proof->data ?? [];

        foreach (['transaction_id', 'paid_at', 'provider', 'invoice_reference', 'method'] as $field) {
            if (array_key_exists($field, $in)) {
                $d[$field] = ($in[$field] !== null && $in[$field] !== '') ? $in[$field] : null;
            }
        }

        if (array_key_exists('amount', $in)) {
            $d['amount'] = ($in['amount'] !== null && $in['amount'] !== '') ? (float) $in['amount'] : null;
        }

        if (array_key_exists('customer_id', $in)) {
            $d['customer_id'] = $in['customer_id'] ?: null;
        }

        if (array_key_exists('receiver_account', $in)) {
            $d['receiver_account'] = $in['receiver_account'] ?: null;
            $d['receiver_phone']   = $in['receiver_account'] ?: null;
        }

        // Quem corrige e guarda está a confirmar que é mesmo um comprovativo.
        $d['is_payment_proof'] = true;
        $d['human_edited']     = true;

        $proof->update(['data' => $d, 'transaction_id' => $d['transaction_id'] ?? null]);

        return $this->analyse($proof->fresh());
    }

    /** Aprova o comprovativo: regista o pagamento, com recibo, através do PaymentService. */
    public function approve(PaymentProof $proof, User $by, bool $auto = false): Payment
    {
        return DB::transaction(function () use ($proof, $by) {
            $proof = PaymentProof::lockForUpdate()->findOrFail($proof->id);

            if (! $proof->isOpen()) {
                throw new ProofException('Este comprovativo já foi tratado.');
            }

            $result = $this->analyse($proof);

            if ($result['blocking']) {
                throw new ProofException('Há erros por corrigir. Corrija os dados ou rejeite o comprovativo.');
            }

            $d      = $proof->fresh()->data ?? [];
            $method = $d['method'] ?? ProofRules::suggestMethod(Payment::methods(), $d['provider'] ?? null, $d['document_type'] ?? null);

            if (! in_array($method, Payment::methods(), true)) {
                throw new ProofException('Escolha um método de pagamento válido.');
            }

            $when  = ProofRules::parseDate($d['paid_at'] ?? null);
            $notes = 'Comprovativo n.º ' . $proof->id . ($when ? ' · transacção de ' . $when->format('d/m/Y H:i') : '')
                . ($auto ? ' · confirmado automaticamente (SMS da entidade)' : (($d['human_edited'] ?? false) ? ' · dados corrigidos pelo operador' : ' · revisto por ' . $by->name));

            $payment = $this->payments->register(
                $result['customer'],
                (float) $d['amount'],
                $method,
                (string) $d['transaction_id'],
                $result['invoice'] ? [$result['invoice']->id] : null,
                $by,
                $notes,
                'proof-' . $proof->id
            );

            $proof->update([
                'status'      => 'aprovado',
                'payment_id'  => $payment->id,
                'reviewed_by' => $by->id,
                'reviewed_at' => now(),
            ]);

            AuditService::log('comprovativo.aprovado', $proof, ['status' => $proof->getOriginal('status')], [
                'status' => 'aprovado', 'payment_id' => $payment->id, 'transaction_id' => $d['transaction_id'], 'automatico' => $auto,
            ]);

            $this->confirmBySms($payment, $result['customer'], $result['invoice']?->fresh());

            return $payment;
        });
    }

    public function reject(PaymentProof $proof, User $by, string $reason): void
    {
        if (! $proof->isOpen()) {
            throw new ProofException('Este comprovativo já foi tratado.');
        }

        $proof->update([
            'status'        => 'rejeitado',
            'reject_reason' => $reason,
            'reviewed_by'   => $by->id,
            'reviewed_at'   => now(),
        ]);

        AuditService::log('comprovativo.rejeitado', $proof, [], ['motivo' => $reason]);

        $customerId = $proof->matched_customer_id ?: $proof->customer_id;

        $this->sms->sendToCustomer(
            $customerId ? Customer::find($customerId) : null,
            Setting::get('brand.name') . ': nao foi possivel validar o comprovativo que enviou. Motivo: ' . $reason . '. Se ja pagou, contacte a entidade.',
            'proof',
            $proof->id
        );
        NotificationService::notify($customerId, 'comprovativo_rejeitado', 'Comprovativo não aceite',
            'O comprovativo que enviou não foi aceite. Motivo: ' . $reason . '. Se já pagou, contacte a entidade.', ['proof_id' => $proof->id]);
    }

    /**
     * Confirma sozinho, sem pessoa, um SMS que chegou pelo telemóvel da entidade, mas só quando
     * TUDO bate certo: valor igual ao saldo da factura, nome do pagador igual, factura em aberto,
     * código inédito e nenhum aviso. Em qualquer dúvida fica para revisão humana.
     */
    public function autoDecide(PaymentProof $proof): ?Payment
    {
        if (! (int) Setting::get('proofs.auto_approve', 0) || $proof->source !== 'sms_entidade' || ! $proof->isOpen()) {
            return null;
        }

        $result = $this->analyse($proof->fresh());

        $strict = ! $result['blocking']
            && ! collect($result['issues'])->contains(fn ($i) => $i['level'] === 'aviso')
            && $result['customer'] && $result['invoice'] && $result['exact'] && $result['name_ok'];

        if (! $strict) {
            return null;
        }

        try {
            return $this->approve($proof, $this->systemUser(), true);
        } catch (ProofException|PaymentException $e) {
            AuditService::log('comprovativo.auto_falhou', $proof, [], ['erro' => $e->getMessage()]);

            return null;
        }
    }

    /** SMS ao consumidor a confirmar o pagamento. */
    private function confirmBySms(Payment $payment, ?Customer $customer, ?Invoice $invoice): void
    {
        $parts = [Setting::get('brand.name') . ': pagamento de ' . number_format((float) $payment->amount, 2, ',', ' ')
            . ' MT recebido (ref ' . $payment->transaction_reference . ').'];

        if ($invoice) {
            $parts[] = 'Factura ' . $invoice->invoice_number
                . ($invoice->status === 'paga' ? ' paga.' : ' com saldo de ' . number_format((float) $invoice->balance, 2, ',', ' ') . ' MT.');
        }

        if ($payment->receipt) {
            $parts[] = 'Recibo ' . $payment->receipt->receipt_number . '.';
        }

        $parts[] = 'Obrigado.';

        $this->sms->sendToCustomer($customer, implode(' ', $parts), 'payment', $payment->id);
    }

    /** Conta interna, sem acesso, em nome da qual se registam as confirmações automáticas. */
    private function systemUser(): User
    {
        $user = User::where('email', 'sistema@sgpa.local')->first();

        if (! $user) {
            $user = new User();
            $user->forceFill([
                'name'      => 'Sistema (confirmação automática)',
                'email'     => 'sistema@sgpa.local',
                'password'  => Hash::make(Str::random(48)),
                'is_active' => false,
            ])->save();
        }

        return $user;
    }
}
