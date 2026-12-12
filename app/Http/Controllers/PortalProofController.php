<?php

namespace App\Http\Controllers;

use App\Exceptions\ProofException;
use App\Models\Customer;
use App\Models\PaymentProof;
use App\Services\ProofService;
use Illuminate\Http\Request;

/** Envio de comprovativos pelo consumidor. Quem decide é sempre a entidade. */
class PortalProofController extends Controller
{
    private const DAILY_LIMIT = 8;

    public function index(Request $request)
    {
        $customer = $this->customer($request);

        return view('portal.proofs', [
            'items' => PaymentProof::where('customer_id', $customer->id)->orderByDesc('id')->paginate(10),
        ]);
    }

    public function store(Request $request, ProofService $service)
    {
        abort_if(
            $request->session()->has('portal_preview') && ! $request->user()->customer_id,
            403,
            'A pré-visualização do portal é só de leitura.'
        );

        $customer = $this->customer($request);

        $data = $request->validate([
            'file' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:3072'],
            'text' => ['nullable', 'string', 'max:4000'],
            'note' => ['nullable', 'string', 'max:150'],
        ], [
            'file.mimes' => 'O ficheiro deve ser uma imagem (JPG, PNG ou WEBP) ou um PDF.',
            'file.max'   => 'O ficheiro não pode ter mais de 3 MB.',
        ]);

        $today = PaymentProof::where('customer_id', $customer->id)->where('created_at', '>=', now()->subDay())->count();

        if ($today >= self::DAILY_LIMIT) {
            return back()->with('error', 'Atingiu o limite de comprovativos por dia. Tente amanhã ou fale com a entidade.');
        }

        try {
            $service->submit($request->file('file'), $data['text'] ?? null, $customer, $request->user(), 'portal', $data['note'] ?? null);
        } catch (ProofException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('portal.proofs')
            ->with('status', 'Comprovativo recebido. A entidade vai validá-lo e o pagamento aparece aqui quando for aprovado.');
    }

    private function customer(Request $request): Customer
    {
        $user = $request->user();

        if ($user->customer_id) {
            return Customer::findOrFail($user->customer_id);
        }

        $preview = $request->session()->get('portal_preview');

        if ($preview && $user->can('customers.view')) {
            return Customer::findOrFail($preview);
        }

        abort(403, 'A sua conta ainda não está ligada a um consumidor. Contacte a entidade.');
    }
}
