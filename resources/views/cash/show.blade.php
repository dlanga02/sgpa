@extends('layouts.app')

@section('title', 'Caixa n.º ' . $session->id)

@php $closed = $session->status === 'fechada'; @endphp

@section('content')
<div class="sg-pagehead">
    <div>
        <h1>Caixa n.º {{ $session->id }}</h1>
        <p>{{ $session->user?->name }} · {!! \App\Support\Ui::pill('cash', $session->status) !!}
            · aberta em {{ \App\Support\Ui::date($session->opened_at, 'd/m/Y H:i') }}
            @if ($closed) · fechada em {{ \App\Support\Ui::date($session->closed_at, 'd/m/Y H:i') }} @endif</p>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('cash.index') }}" class="btn btn-outline-secondary">Voltar</a>
        <button type="button" class="btn btn-outline-primary" onclick="window.print()"><i class="bi bi-printer me-1"></i>Imprimir</button>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-5">
        <div class="card mb-3">
            <div class="card-header">Recebimentos por método</div>
            <div class="table-responsive">
                <table class="table">
                    <thead><tr><th>Método</th><th class="num">Pagamentos</th><th class="num">Valor</th></tr></thead>
                    <tbody>
                    @forelse ($summary['by_method'] as $row)
                        <tr><td>{{ $row->payment_method }}</td><td class="num">{{ $row->n }}</td><td class="num">{{ \App\Support\Ui::mt($row->total) }}</td></tr>
                    @empty
                        <tr><td colspan="3" class="sg-empty">Sem recebimentos nesta caixa.</td></tr>
                    @endforelse
                    </tbody>
                    <tfoot>
                        <tr><td colspan="2" class="text-end text-muted">Total recebido</td><td class="num fw-bold">{{ \App\Support\Ui::mt($closed ? $session->total_collected : $summary['collected']) }}</td></tr>
                        <tr><td colspan="2" class="text-end text-muted">Estornos</td><td class="num">{{ \App\Support\Ui::mt($closed ? $session->total_reversed : $summary['reversed']) }}</td></tr>
                    </tfoot>
                </table>
            </div>
        </div>

        <div class="card mb-3">
            <div class="card-header">Dinheiro físico</div>
            <div class="card-body p-4 small">
                <div class="d-flex justify-content-between py-1"><span class="text-muted">Saldo inicial</span><span>{{ \App\Support\Ui::mt($session->opening_balance) }}</span></div>
                <div class="d-flex justify-content-between py-1"><span class="text-muted">Recebido em numerário</span><span>{{ \App\Support\Ui::mt($summary['cash']) }}</span></div>
                <div class="d-flex justify-content-between py-1 fw-semibold"><span>Valor esperado na caixa</span><span>{{ \App\Support\Ui::mt($closed ? $session->expected_cash : $summary['expected']) }}</span></div>
                @if ($closed)
                    <div class="d-flex justify-content-between py-1"><span class="text-muted">Dinheiro contado</span><span>{{ \App\Support\Ui::mt($session->counted_cash) }}</span></div>
                    <div class="d-flex justify-content-between py-1 fw-bold {{ abs($session->difference) > 0.004 ? 'text-danger' : 'text-success' }}"><span>Diferença</span><span>{{ \App\Support\Ui::mt($session->difference) }}</span></div>
                    @if ($session->notes) <div class="pt-2 text-muted">Notas: {{ $session->notes }}</div> @endif
                @endif
            </div>
        </div>

        @if ($canClose)
            <div class="card d-print-none">
                <div class="card-header">Fechar caixa</div>
                <div class="card-body p-4">
                    <form method="POST" action="{{ route('cash.close', $session) }}" onsubmit="return confirm('Fechar a caixa? Depois de fechada não se altera.')">
                        @csrf
                        <label for="counted_cash" class="form-label">Dinheiro contado (MT)</label>
                        <input id="counted_cash" name="counted_cash" type="number" step="0.01" min="0" value="{{ old('counted_cash') }}" class="form-control mb-1 @error('counted_cash') is-invalid @enderror">
                        @error('counted_cash') <div class="invalid-feedback d-block mb-1">{{ $message }}</div> @enderror
                        <label for="notes" class="form-label mt-2">Notas (opcional)</label>
                        <input id="notes" name="notes" value="{{ old('notes') }}" class="form-control mb-3">
                        <button class="btn btn-primary" type="submit">Fechar caixa</button>
                    </form>
                </div>
            </div>
        @endif
    </div>

    <div class="col-lg-7">
        <div class="card">
            <div class="card-header">Pagamentos desta caixa</div>
            <div class="table-responsive">
                <table class="table">
                    <thead><tr><th>Pagamento</th><th>Consumidor</th><th>Método</th><th class="num">Valor</th><th>Estado</th></tr></thead>
                    <tbody>
                    @forelse ($payments as $p)
                        <tr>
                            <td class="fw-semibold"><a href="{{ route('payments.show', $p) }}" class="text-decoration-none">{{ $p->payment_number }}</a></td>
                            <td>{{ $p->customer?->full_name }}</td>
                            <td>{{ $p->payment_method }}</td>
                            <td class="num">{{ \App\Support\Ui::mt($p->amount) }}</td>
                            <td>{!! \App\Support\Ui::pill('payment', $p->status) !!}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="sg-empty">Ainda não há pagamentos nesta caixa.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
