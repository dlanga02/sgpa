@extends('layouts.app')

@section('title', 'Facturação')

@section('content')
<div class="sg-pagehead">
    <div>
        <h1>Facturação</h1>
        <p>{{ $totals['count'] }} {{ $totals['count'] === 1 ? 'factura' : 'facturas' }} · facturado {{ \App\Support\Ui::mt($totals['total']) }} · por receber {{ \App\Support\Ui::mt($totals['balance']) }}</p>
    </div>
    @can('invoices.create')
        <a href="{{ route('invoices.batch') }}" class="btn btn-primary"><i class="bi bi-layers me-1"></i>Facturação em lote</a>
    @endcan
</div>

<form method="GET" class="row g-2 mb-3">
    <div class="col-md-5"><input type="search" name="q" value="{{ request('q') }}" class="form-control" placeholder="N.º da factura ou consumidor"></div>
    <div class="col-6 col-md-3"><input type="month" name="period" value="{{ request('period') }}" class="form-control" aria-label="Período"></div>
    <div class="col-6 col-md-2">
        <select name="status" class="form-select" aria-label="Estado">
            <option value="">Todos os estados</option>
            @foreach ($statuses as $k => $l) <option value="{{ $k }}" @selected(request('status') === $k)>{{ $l }}</option> @endforeach
        </select>
    </div>
    <div class="col-md-2 d-grid"><button class="btn btn-outline-primary" type="submit">Filtrar</button></div>
</form>

<div class="card">
    <div class="table-responsive">
        <table class="table">
            <thead><tr><th>Factura</th><th>Consumidor</th><th>Período</th><th>Vencimento</th><th class="num">Total</th><th class="num">Saldo</th><th>Estado</th></tr></thead>
            <tbody>
            @forelse ($invoices as $inv)
                <tr>
                    <td class="text-nowrap fw-semibold"><a href="{{ route('invoices.show', $inv) }}" class="text-decoration-none">{{ $inv->invoice_number }}</a></td>
                    <td>{{ $inv->customer?->full_name }}<div class="text-muted small">{{ $inv->customer?->customer_code }}</div></td>
                    <td>{{ $inv->billing_period }}</td>
                    <td class="text-nowrap">{{ \App\Support\Ui::date($inv->due_date) }}</td>
                    <td class="num">{{ \App\Support\Ui::mt($inv->total_amount) }}</td>
                    <td class="num fw-semibold">{{ \App\Support\Ui::mt($inv->balance) }}</td>
                    <td>{!! \App\Support\Ui::pill('invoice', $inv->status) !!}</td>
                </tr>
            @empty
                <tr><td colspan="7" class="sg-empty">Nenhuma factura encontrada. As facturas nascem das leituras: registe uma leitura e gere a factura.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-3">{{ $invoices->links() }}</div>
@endsection
