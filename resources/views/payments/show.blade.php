@extends('layouts.app')

@section('title', 'Pagamento ' . $payment->payment_number)

@section('content')
<div class="sg-pagehead">
    <div>
        <h1>Pagamento {{ $payment->payment_number }}</h1>
        <p>{!! \App\Support\Ui::pill('payment', $payment->status) !!} · {{ \App\Support\Ui::date($payment->payment_date, 'd/m/Y H:i') }}</p>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('payments.index') }}" class="btn btn-outline-secondary">Voltar</a>
        @if ($payment->receipt)
            @can('receipts.view')
                <a href="{{ route('receipts.pdf', $payment->receipt) }}" target="_blank" class="btn btn-primary"><i class="bi bi-printer me-1"></i>Recibo {{ $payment->receipt->receipt_number }}</a>
            @endcan
        @endif
    </div>
</div>

@if ($payment->status === 'estornado')
    <div class="alert alert-danger">
        <strong>Pagamento estornado</strong> em {{ \App\Support\Ui::date($payment->reversed_at, 'd/m/Y H:i') }}
        por {{ $payment->reverser?->name ?? '—' }}. Motivo: {{ $payment->reversal_reason }}
    </div>
@endif

<div class="row g-3">
    <div class="col-lg-7">
        <div class="card mb-3">
            <div class="card-header">Facturas pagas com este pagamento</div>
            <div class="table-responsive">
                <table class="table">
                    <thead><tr><th>Factura</th><th>Período</th><th class="num">Valor aplicado</th><th>Estado actual</th></tr></thead>
                    <tbody>
                    @forelse ($payment->allocations as $a)
                        <tr>
                            <td><a href="{{ route('invoices.show', $a->invoice) }}" class="text-decoration-none fw-semibold">{{ $a->invoice?->invoice_number }}</a></td>
                            <td>{{ $a->invoice?->billing_period }}</td>
                            <td class="num">{{ \App\Support\Ui::mt($a->amount_allocated) }}</td>
                            <td>{!! \App\Support\Ui::pill('invoice', $a->invoice?->status) !!}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="sg-empty">Este pagamento ainda não foi aplicado a nenhuma factura.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            @if ($payment->status === 'confirmado' && $payment->unallocated_amount > 0)
                <div class="card-body border-top py-2 small text-muted">Pagamento antecipado por aplicar: <strong>{{ \App\Support\Ui::mt($payment->unallocated_amount) }}</strong>. Será abatido à próxima factura.</div>
            @endif
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card mb-3">
            <div class="card-header">Detalhes</div>
            <div class="card-body p-4 small">
                <div class="d-flex justify-content-between py-1"><span class="text-muted">Valor</span><strong>{{ \App\Support\Ui::mt($payment->amount) }}</strong></div>
                <div class="d-flex justify-content-between py-1"><span class="text-muted">Consumidor</span><a href="{{ route('customers.show', $payment->customer) }}" class="text-decoration-none">{{ $payment->customer?->full_name }}</a></div>
                <div class="d-flex justify-content-between py-1"><span class="text-muted">Método</span><span>{{ $payment->payment_method }}</span></div>
                @if ($payment->transaction_reference) <div class="d-flex justify-content-between py-1"><span class="text-muted">Referência</span><span>{{ $payment->transaction_reference }}</span></div> @endif
                <div class="d-flex justify-content-between py-1"><span class="text-muted">Recebido por</span><span>{{ $payment->receiver?->name ?? '—' }}</span></div>
                @if ($payment->session) <div class="d-flex justify-content-between py-1"><span class="text-muted">Caixa</span>@can('cash.manage')<a href="{{ route('cash.show', $payment->session) }}" class="text-decoration-none">n.º {{ $payment->session->id }}</a>@endcan</div> @endif
                @if ($payment->notes) <div class="py-1"><span class="text-muted">Observações</span><div>{{ $payment->notes }}</div></div> @endif
            </div>
        </div>

        @can('payments.reverse')
            @if ($payment->status === 'confirmado')
                <div class="card">
                    <div class="card-header">Estornar pagamento</div>
                    <div class="card-body p-4">
                        <p class="text-muted small">O estorno repõe o saldo das facturas e fica registado. Exige motivo e a sua palavra-passe.</p>
                        <form method="POST" action="{{ route('payments.reverse', $payment) }}" onsubmit="return confirm('Estornar o pagamento {{ e($payment->payment_number) }}?')">
                            @csrf
                            <input name="reversal_reason" class="form-control mb-2 @error('reversal_reason') is-invalid @enderror" placeholder="Motivo do estorno" value="{{ old('reversal_reason') }}">
                            @error('reversal_reason') <div class="invalid-feedback d-block mb-1">{{ $message }}</div> @enderror
                            <input name="password" type="password" autocomplete="current-password" class="form-control mb-1 @error('password') is-invalid @enderror" placeholder="A sua palavra-passe">
                            @error('password') <div class="invalid-feedback d-block mb-1">{{ $message }}</div> @enderror
                            <button class="btn btn-outline-danger btn-sm mt-2" type="submit">Estornar</button>
                        </form>
                    </div>
                </div>
            @endif
        @endcan
    </div>
</div>
@endsection
