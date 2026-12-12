<?php

namespace App\Http\Controllers;

use App\Exceptions\PaymentException;
use App\Exceptions\ProofException;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\PaymentProof;
use App\Services\ProofService;
use App\Support\ProofRules;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ProofController extends Controller
{
    public function index(Request $request)
    {
        $proofs = PaymentProof::with(['customer:id,customer_code,full_name', 'matchedCustomer:id,customer_code,full_name'])
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->when($request->filled('source'), fn ($q) => $q->where('source', $request->source))
            ->when($request->filled('q'), function ($q) use ($request) {
                $q->where(function ($w) use ($request) {
                    $w->where('transaction_id', 'like', '%' . $request->q . '%')
                        ->orWhereHas('customer', fn ($c) => $c->search($request->q))
                        ->orWhereHas('matchedCustomer', fn ($c) => $c->search($request->q));
                });
            })
            ->orderByRaw("CASE WHEN status IN ('recebido','lido','falhou') THEN 0 ELSE 1 END")
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('proofs.index', [
            'proofs' => $proofs,
            'counts' => PaymentProof::selectRaw('status, COUNT(*) as n')->groupBy('status')->pluck('n', 'status'),
        ]);
    }

    public function create(Request $request)
    {
        $customer = ($id = $request->old('customer_id') ?? $request->query('customer')) ? Customer::find($id) : null;

        return view('proofs.form', ['selected' => $this->option($customer)]);
    }

    public function store(Request $request, ProofService $service)
    {
        $data = $request->validate([
            'customer_id' => ['nullable', 'exists:customers,id'],
            'file'        => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:3072'],
            'text'        => ['nullable', 'string', 'max:4000'],
            'note'        => ['nullable', 'string', 'max:150'],
        ], [
            'file.mimes' => 'O ficheiro deve ser uma imagem (JPG, PNG ou WEBP) ou um PDF.',
            'file.max'   => 'O ficheiro não pode ter mais de 3 MB.',
        ]);

        try {
            $proof = $service->submit(
                $request->file('file'),
                $data['text'] ?? null,
                ! empty($data['customer_id']) ? Customer::find($data['customer_id']) : null,
                $request->user(),
                'caixa',
                $data['note'] ?? null
            );
        } catch (ProofException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        $message = $proof->status === 'lido'
            ? 'Comprovativo lido. Confira os dados e aprove.'
            : 'Comprovativo guardado, mas a leitura por IA falhou: ' . $proof->extraction_error . ' Pode preencher os dados à mão.';

        return redirect()->route('proofs.show', $proof)->with($proof->status === 'lido' ? 'status' : 'error', $message);
    }

    public function show(PaymentProof $proof)
    {
        $proof->load(['customer', 'matchedCustomer', 'matchedInvoice', 'payment', 'submitter', 'reviewer']);

        $d        = $proof->data ?? [];
        $customer = $proof->matchedCustomer;
        $methods  = Payment::methods();

        return view('proofs.show', [
            'proof'    => $proof,
            'd'        => $d,
            'issues'   => $proof->issues ?? [],
            'methods'  => $methods,
            'method'   => $d['method'] ?? ProofRules::suggestMethod($methods, $d['provider'] ?? null, $d['document_type'] ?? null),
            'selected' => $this->option($customer),
            'open'     => $customer ? Invoice::where('customer_id', $customer->id)->open()->orderBy('due_date')->get(['id', 'invoice_number', 'balance']) : collect(),
        ]);
    }

    /** O original fica em disco privado: só se serve a quem tem permissão. */
    public function file(PaymentProof $proof)
    {
        abort_unless($proof->file_path && Storage::disk('local')->exists($proof->file_path), 404);

        return Storage::disk('local')->response($proof->file_path);
    }

    public function retry(PaymentProof $proof, ProofService $service)
    {
        if (! $proof->isOpen()) {
            return back()->with('error', 'Este comprovativo já foi tratado.');
        }

        $proof = $service->read($proof);

        return $proof->status === 'lido'
            ? back()->with('status', 'Comprovativo lido de novo.')
            : back()->with('error', 'A leitura falhou: ' . $proof->extraction_error);
    }

    public function update(Request $request, PaymentProof $proof, ProofService $service)
    {
        $data = $request->validate([
            'action'            => ['required', 'in:validate,approve'],
            'amount'            => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'transaction_id'    => ['nullable', 'string', 'max:100'],
            'paid_at'           => ['nullable', 'date'],
            'receiver_account'  => ['nullable', 'string', 'max:100'],
            'invoice_reference' => ['nullable', 'string', 'max:30'],
            'customer_id'       => ['nullable', 'exists:customers,id'],
            'method'            => ['nullable', 'string', 'max:50'],
        ], ['numeric' => 'Indique um valor válido.', 'paid_at.date' => 'Indique uma data válida.']);

        if (! $proof->isOpen()) {
            return back()->with('error', 'Este comprovativo já foi tratado.');
        }

        $result = $service->saveCorrections($proof, $data);

        if ($data['action'] === 'validate') {
            return back()->with($result['blocking'] ? 'error' : 'status', $result['blocking']
                ? 'Há erros por corrigir (veja a lista).'
                : 'Dados validados. Pode aprovar.');
        }

        try {
            $payment = $service->approve($proof, $request->user());
        } catch (ProofException|PaymentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('payments.show', $payment)
            ->with('status', "Comprovativo aprovado. Pagamento {$payment->payment_number} registado e recibo emitido.");
    }

    public function reject(Request $request, PaymentProof $proof, ProofService $service)
    {
        $data = $request->validate(
            ['reject_reason' => ['required', 'string', 'max:255']],
            ['reject_reason.required' => 'Indique o motivo da rejeição.']
        );

        try {
            $service->reject($proof, $request->user(), $data['reject_reason']);
        } catch (ProofException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('proofs.index')->with('status', 'Comprovativo rejeitado.');
    }

    private function option(?Customer $customer): ?array
    {
        return $customer ? [
            'id'       => $customer->id,
            'title'    => $customer->customer_code . ' · ' . $customer->full_name,
            'subtitle' => $customer->neighborhood ?: '',
        ] : null;
    }
}
