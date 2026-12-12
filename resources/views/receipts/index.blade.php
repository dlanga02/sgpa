@extends('layouts.app')

@section('title', 'Recibos')

@section('content')
<div class="sg-pagehead">
    <div>
        <h1>Recibos</h1>
        <p>Cada pagamento confirmado tem um recibo. Pode reimprimi-lo as vezes que for preciso.</p>
    </div>
</div>

<form method="GET" class="row g-2 mb-3">
    <div class="col-md-5"><input type="search" name="q" value="{{ request('q') }}" class="form-control" placeholder="N.º do recibo, do pagamento ou consumidor"></div>
    <div class="col-6 col-md-2"><input type="date" name="from" value="{{ request('from') }}" class="form-control" aria-label="De"></div>
    <div class="col-6 col-md-2"><input type="date" name="to" value="{{ request('to') }}" class="form-control" aria-label="Até"></div>
    <div class="col-md-2 d-grid"><button class="btn btn-outline-primary" type="submit">Filtrar</button></div>
</form>

<div class="card">
    <div class="table-responsive">
        <table class="table">
            <thead><tr><th>Recibo</th><th>Pagamento</th><th>Consumidor</th><th>Emitido em</th><th class="num">Valor</th><th>Estado</th><th class="text-end">PDF</th></tr></thead>
            <tbody>
            @forelse ($receipts as $r)
                <tr>
                    <td class="fw-semibold text-nowrap">{{ $r->receipt_number }}</td>
                    <td>@if ($r->payment)<a href="{{ route('payments.show', $r->payment) }}" class="text-decoration-none">{{ $r->payment->payment_number }}</a>@endif</td>
                    <td>{{ $r->payment?->customer?->full_name }}<div class="text-muted small">{{ $r->payment?->customer?->customer_code }}</div></td>
                    <td class="text-nowrap">{{ \App\Support\Ui::date($r->issued_at, 'd/m/Y H:i') }}</td>
                    <td class="num">{{ \App\Support\Ui::mt($r->payment?->amount) }}</td>
                    <td>{!! \App\Support\Ui::pill('payment', $r->payment?->status) !!}</td>
                    <td class="text-end"><a href="{{ route('receipts.pdf', $r) }}" target="_blank" class="btn btn-sm btn-outline-secondary"><i class="bi bi-printer"></i></a></td>
                </tr>
            @empty
                <tr><td colspan="7" class="sg-empty">Ainda não há recibos.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-3">{{ $receipts->links() }}</div>
@endsection
