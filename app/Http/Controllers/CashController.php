<?php

namespace App\Http\Controllers;

use App\Models\CashSession;
use App\Services\AuditService;
use Illuminate\Http\Request;

class CashController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        $current = CashSession::where('user_id', $user->id)->where('status', 'aberta')->first();

        $sessions = CashSession::with('user:id,name')
            ->when(! $user->can('reports.view'), fn ($q) => $q->where('user_id', $user->id))
            ->orderByDesc('id')
            ->paginate(10);

        return view('cash.index', ['current' => $current, 'sessions' => $sessions]);
    }

    public function open(Request $request)
    {
        $data = $request->validate(
            ['opening_balance' => ['required', 'numeric', 'min:0', 'max:99999999']],
            ['opening_balance.required' => 'Indique o saldo inicial (0 se a caixa começa vazia).']
        );

        if (CashSession::where('user_id', $request->user()->id)->where('status', 'aberta')->exists()) {
            return back()->with('error', 'Já tem uma caixa aberta. Feche-a antes de abrir outra.');
        }

        $session = CashSession::create([
            'user_id'         => $request->user()->id,
            'opened_at'       => now(),
            'opening_balance' => round((float) $data['opening_balance'], 2),
            'status'          => 'aberta',
        ]);

        AuditService::log('caixa.aberta', $session, [], ['opening_balance' => $session->opening_balance]);

        return redirect()->route('cash.show', $session)->with('status', 'Caixa aberta. Os pagamentos que registar ficam associados a esta caixa.');
    }

    public function show(Request $request, CashSession $cashSession)
    {
        $this->authorizeView($request, $cashSession);

        $cashSession->load('user');
        $payments = $cashSession->payments()->with(['customer:id,customer_code,full_name', 'receipt:id,payment_id,receipt_number'])->orderBy('id')->get();

        return view('cash.show', [
            'session'  => $cashSession,
            'summary'  => $cashSession->summary(),
            'payments' => $payments,
            'canClose' => $cashSession->status === 'aberta'
                && ($cashSession->user_id === $request->user()->id),
        ]);
    }

    public function close(Request $request, CashSession $cashSession)
    {
        abort_unless($cashSession->user_id === $request->user()->id, 403, 'Só quem abriu a caixa a pode fechar.');

        if ($cashSession->status !== 'aberta') {
            return back()->with('error', 'Esta caixa já está fechada.');
        }

        $data = $request->validate([
            'counted_cash' => ['required', 'numeric', 'min:0', 'max:99999999'],
            'notes'        => ['nullable', 'string', 'max:500'],
        ], ['counted_cash.required' => 'Indique o dinheiro contado na caixa.']);

        $summary = $cashSession->summary();
        $counted = round((float) $data['counted_cash'], 2);

        $cashSession->update([
            'closed_at'       => now(),
            'status'          => 'fechada',
            'total_collected' => $summary['collected'],
            'total_reversed'  => $summary['reversed'],
            'expected_cash'   => $summary['expected'],
            'counted_cash'    => $counted,
            'difference'      => round($counted - $summary['expected'], 2),
            'notes'           => $data['notes'] ?? null,
        ]);

        AuditService::log('caixa.fechada', $cashSession, [], $cashSession->only([
            'total_collected', 'total_reversed', 'expected_cash', 'counted_cash', 'difference',
        ]));

        return redirect()->route('cash.show', $cashSession)->with('status', 'Caixa fechada. Pode imprimir o relatório de fecho.');
    }

    private function authorizeView(Request $request, CashSession $session): void
    {
        abort_unless(
            $session->user_id === $request->user()->id || $request->user()->can('reports.view'),
            403,
            'Não tem acesso a esta caixa.'
        );
    }
}
