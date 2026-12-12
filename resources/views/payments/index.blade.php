@extends('layouts.app')

@section('title', 'Pagamentos')

@section('content')
<div class="sg-pagehead">
    <div>
        <h1>Pagamentos</h1>
        <p>Recebido nesta pesquisa: {{ \App\Support\Ui::mt($total) }}</p>
    </div>
    @can('payments.create')
        <a href="{{ route('payments.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i>Registar pagamento</a>
    @endcan
</div>

<form method="GET" class="row g-2 mb-3">
    <div class="col-md-3"><input type="search" name="q" value="{{ request('q') }}" class="form-control" placeholder="N.º, referência ou consumidor"></div>
    <div class="col-6 col-md-2">
        <select name="method" class="form-select" aria-label="Método">
            <option value="">Todos os métodos</option>
            @foreach ($methods as $m) <option value="{{ $m }}" @selected(request('method') === $m)>{{ $m }}</option> @endforeach
        </select>
    </div>
    <div class="col-6 col-md-2">
        <select name="status" class="form-select" aria-label="Estado">
            <option value="">Todos os estados</option>
            <option value="confirmado" @selected(request('status') === 'confirmado')>Confirmado</option>
            <option value="estornado" @selected(request('status') === 'estornado')>Estornado</option>
        </select>
    </div>
    <div class="col-6 col-md-2"><input type="date" name="from" value="{{ request('from') }}" class="form-control" aria-label="De"></div>
    <div class="col-6 col-md-2"><input type="date" name="to" value="{{ request('to') }}" class="form-control" aria-label="Até"></div>
    <div class="col-md-1 d-grid"><button class="btn btn-outline-primary" type="submit">Filtrar</button></div>
</form>

<div class="card">
    <div class="table-responsive">
        <table class="table">
            <thead><tr><th>Pagamento</th><th>Consumidor</th><th>Método</th><th>Data</th><th class="num">Valor</th><th>Estado</th><th class="text-end">Recibo</th></tr></thead>
            <tbody>
            @forelse ($payments as $p)
                <tr>
                    <td class="text-nowrap fw-semibold"><a href="{{ route('payments.show', $p) }}" class="text-decoration-none">{{ $p->payment_number }}</a></td>
                    <td>{{ $p->customer?->full_name }}<div class="text-muted small">{{ $p->customer?->customer_code }}</div></td>
                    <td>{{ $p->payment_method }}@if ($p->transaction_reference)<div class="text-muted small">{{ $p->transaction_reference }}</div>@endif</td>
                    <td class="text-nowrap">{{ \App\Support\Ui::date($p->payment_date, 'd/m/Y H:i') }}</td>
                    <td class="num fw-semibold">{{ \App\Support\Ui::mt($p->amount) }}</td>
                    <td>{!! \App\Support\Ui::pill('payment', $p->status) !!}</td>
                    <td class="text-end">
                        @if ($p->receipt)
                            @can('receipts.view') <a href="{{ route('receipts.pdf', $p->receipt) }}" target="_blank" class="btn btn-sm btn-outline-secondary">{{ $p->receipt->receipt_number }}</a> @endcan
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="sg-empty">Nenhum pagamento encontrado.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-3">{{ $payments->links() }}</div>
@endsection
