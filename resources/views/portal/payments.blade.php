@extends('layouts.app')

@section('title', 'Os meus pagamentos')

@section('content')
<div class="sg-pagehead">
    <div>
        <h1>Os meus pagamentos</h1>
        <p>Pagamentos recebidos e respectivos recibos.</p>
    </div>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table">
            <thead><tr><th>Pagamento</th><th>Data</th><th>Método</th><th class="num">Valor</th><th>Estado</th><th class="text-end">Recibo</th></tr></thead>
            <tbody>
            @forelse ($payments as $p)
                <tr>
                    <td class="fw-semibold text-nowrap">{{ $p->payment_number }}</td>
                    <td class="text-nowrap">{{ \App\Support\Ui::date($p->payment_date, 'd/m/Y H:i') }}</td>
                    <td>{{ $p->payment_method }}@if ($p->transaction_reference)<div class="text-muted small">{{ $p->transaction_reference }}</div>@endif</td>
                    <td class="num fw-semibold">{{ \App\Support\Ui::mt($p->amount) }}</td>
                    <td>{!! \App\Support\Ui::pill('payment', $p->status) !!}</td>
                    <td class="text-end">@if ($p->receipt)<a href="{{ route('portal.receipt.pdf', $p->receipt) }}" target="_blank" class="btn btn-sm btn-outline-secondary"><i class="bi bi-printer me-1"></i>{{ $p->receipt->receipt_number }}</a>@endif</td>
                </tr>
            @empty
                <tr><td colspan="6" class="sg-empty">Ainda não tem pagamentos.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-3">{{ $payments->links() }}</div>
@endsection
