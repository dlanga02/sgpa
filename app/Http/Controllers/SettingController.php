<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Models\Setting;
use App\Services\AuditService;
use Illuminate\Http\Request;

class SettingController extends Controller
{
    /** chave => [etiqueta, tipo, regras, ajuda] */
    private const FIELDS = [
        'Marca (aparece no menu, no ecrã de entrada e no separador do navegador)' => [
            'brand.name'    => ['Sigla ou nome curto', 'text', ['required', 'string', 'max:20'], 'Até 20 caracteres. Exemplo: o nome curto da entidade.'],
            'brand.tagline' => ['Subtítulo', 'text', ['nullable', 'string', 'max:60'], 'Aparece por baixo da sigla. Pode ficar em branco.'],
        ],
        'Entidade (aparece nas facturas e recibos)' => [
            'org.name'    => ['Nome da entidade', 'text', ['required', 'string', 'max:150'], null],
            'org.nuit'    => ['NUIT', 'text', ['nullable', 'string', 'max:30'], null],
            'org.address' => ['Endereço', 'text', ['nullable', 'string', 'max:200'], null],
            'org.phone'   => ['Telefone', 'text', ['nullable', 'string', 'max:50'], null],
            'org.email'   => ['Email', 'email', ['nullable', 'email', 'max:150'], null],
        ],
        'Facturação e multas' => [
            'billing.due_days'        => ['Prazo de pagamento (dias)', 'number', ['required', 'integer', 'min:1', 'max:120'], 'Dias entre a emissão e o vencimento da factura.'],
            'billing.penalty_percent' => ['Multa por atraso (%)', 'number', ['required', 'numeric', 'min:0', 'max:100'], 'Percentagem do saldo em dívida, aplicada uma vez por factura vencida. 0 desliga as multas.'],
            'billing.grace_days'      => ['Dias de tolerância', 'number', ['required', 'integer', 'min:0', 'max:120'], 'Dias depois do vencimento antes de aplicar a multa.'],
            'fees.disconnection'      => ['Taxa de corte (MT)', 'number', ['required', 'numeric', 'min:0', 'max:9999999'], 'Segue na próxima factura do consumidor.'],
            'fees.reconnection'       => ['Taxa de religação (MT)', 'number', ['required', 'numeric', 'min:0', 'max:9999999'], 'Segue na próxima factura do consumidor.'],
        ],
        'Leituras' => [
            'reading.abnormal_factor' => ['Alerta de consumo anormal (vezes a média)', 'number', ['required', 'numeric', 'min:1', 'max:50'], 'Uma leitura é marcada como anormal quando o consumo passa este múltiplo da média.'],
            'reading.estimate_months' => ['Leituras usadas na média', 'number', ['required', 'integer', 'min:1', 'max:12'], 'Quantas leituras anteriores entram no cálculo da média e das estimativas.'],
        ],
        'Comprovativos de pagamento (leitura por IA)' => [
            'proofs.ai_enabled'  => ['Ler comprovativos com IA', 'bool', ['nullable', 'boolean'], 'Desligado, os comprovativos ficam para preenchimento manual. A chave da API fica no ficheiro .env.'],
            'proofs.auto_approve' => ['Confirmar automaticamente os SMS da entidade', 'bool', ['nullable', 'boolean'], 'Só vale para SMS que chegam pelo telemóvel da entidade. Exige valor igual ao da factura, nome igual, factura em aberto e nenhum aviso. Comece com isto desligado.'],
            'sms.enabled'        => ['Enviar SMS de confirmação ao consumidor', 'bool', ['nullable', 'boolean'], 'Sem um serviço de SMS configurado no .env, as mensagens ficam só registadas.'],
            'proofs.model'       => ['Modelo da IA', 'text', ['required', 'string', 'max:80'], 'Nome do modelo da API da Anthropic. Tem de aceitar imagens e saídas estruturadas.'],
            'proofs.receivers'   => ['Números e contas da entidade', 'text', ['nullable', 'string', 'max:500'], 'Números M-Pesa e e-Mola e NIB que recebem pagamentos, separados por vírgula. Sem isto, o destino dos comprovativos não é verificado.'],
            'proofs.max_age_days' => ['Idade máxima do comprovativo (dias)', 'number', ['required', 'integer', 'min:1', 'max:365'], 'Comprovativos mais antigos geram um aviso.'],
        ],
        'Pagamentos e caixa' => [
            'payments.methods'          => ['Métodos de pagamento', 'text', ['required', 'string', 'max:300'], 'Separados por vírgula. "Numerário" é o único que conta para o dinheiro físico da caixa e tem de existir.'],
            'cash.require_open_session' => ['Exigir caixa aberta para receber', 'bool', ['nullable', 'boolean'], 'Quando ligado, só se registam pagamentos com a caixa do operador aberta.'],
        ],
    ];

    public function edit()
    {
        $values = [];
        foreach (self::FIELDS as $fields) {
            foreach ($fields as $key => $_) {
                $values[$key] = Setting::get($key);
            }
        }

        return view('settings.edit', ['groups' => self::FIELDS, 'values' => $values]);
    }

    public function update(Request $request)
    {
        // O PHP troca os pontos dos nomes dos campos por "_", por isso o formulário usa "__".
        $rules = [];
        foreach (self::FIELDS as $fields) {
            foreach ($fields as $key => [, , $fieldRules]) {
                $rules[$this->field($key)] = $fieldRules;
            }
        }

        $data = $request->validate($rules, [
            'required' => 'Este campo é obrigatório.',
            'numeric'  => 'Indique um número válido.',
            'integer'  => 'Indique um número inteiro.',
            'min'      => 'O valor é demasiado baixo.',
            'max'      => 'O valor é demasiado alto.',
            'email'    => 'Indique um email válido.',
        ]);

        $methods = array_values(array_filter(array_map('trim', explode(',', $data[$this->field('payments.methods')]))));
        if (! in_array(Payment::CASH_METHOD, $methods, true)) {
            return back()->withInput()->withErrors([$this->field('payments.methods') => 'A lista tem de incluir "' . Payment::CASH_METHOD . '".']);
        }

        $old = [];
        $new = [];

        foreach (self::FIELDS as $fields) {
            foreach ($fields as $key => [, $type]) {
                $value = $type === 'bool' ? ($request->boolean($this->field($key)) ? '1' : '0') : ($data[$this->field($key)] ?? '');
                if ($key === 'payments.methods') {
                    $value = implode(',', $methods);
                }

                $old[$key] = Setting::get($key);
                if ((string) $old[$key] !== (string) $value) {
                    $new[$key] = $value;
                }
                Setting::put($key, $value);
            }
        }

        if ($new) {
            AuditService::log('configuracoes.alteradas', null, array_intersect_key($old, $new), $new);
        }

        return back()->with('status', 'Configurações guardadas.');
    }

    private function field(string $key): string
    {
        return str_replace('.', '__', $key);
    }
}
