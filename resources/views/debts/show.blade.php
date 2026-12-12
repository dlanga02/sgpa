@extends('layouts.app')

@section('title', 'Dívida de ' . $customer->full_name)

@php $connPill = ['activa' => 'ok', 'suspensa' => 'warn', 'cortada' => 'bad', 'inactiva' => 'off']; @endphp

@section('content')
<div class="sg-pagehead">
    <div>
        <h1>{{ $customer->full_name }}</h1>
        <p>{{ $customer->customer_code }} · {{ $customer->phone ?: 'sem telefone' }} · em dívida <strong class="text-danger">{{ \App\Support\Ui::mt($total) }}</strong>
            @if ($overdue > 0) (vencido {{ \App\Support\Ui::mt($overdue) }}) @endif</p>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('debts.index') }}" class="btn btn-outline-secondary">Voltar</a>
        <a href="{{ route('customers.show', $customer) }}" class="btn btn-outline-secondary">Ficha</a>
        @can('payments.create') <a href="{{ route('payments.create', ['customer' => $customer->id]) }}" class="btn btn-primary">Registar pagamento</a> @endcan
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-8">
        <div class="card mb-3">
            <div class="card-header">Facturas por pagar</div>
            <div class="table-responsive">
                <table class="table">
                    <thead><tr><th>Factura</th><th>Período</th><th>Vencimento</th><th class="num">Total</th><th class="num">Saldo</th><th>Estado</th></tr></thead>
                    <tbody>
                    @forelse ($invoices as $i)
                        <tr>
                            <td><a href="{{ route('invoices.show', $i) }}" class="fw-semibold text-decoration-none">{{ $i->invoice_number }}</a></td>
                            <td>{{ $i->billing_period }}</td>
                            <td class="text-nowrap">{{ \App\Support\Ui::date($i->due_date) }}</td>
                            <td class="num">{{ \App\Support\Ui::mt($i->total_amount) }}</td>
                            <td class="num fw-semibold">{{ \App\Support\Ui::mt($i->balance) }}</td>
                            <td>{!! \App\Support\Ui::pill('invoice', $i->status) !!}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="sg-empty">Sem facturas por pagar.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card">
            <div class="card-header">Multas e taxas por facturar</div>
            <div class="table-responsive">
                <table class="table">
                    <thead><tr><th>Descrição</th><th>Tipo</th><th class="num">Valor</th></tr></thead>
                    <tbody>
                    @forelse ($penalties as $p)
                        <tr><td>{{ $p->description }}</td><td>{{ \App\Models\Penalty::TYPES[$p->type] ?? $p->type }}</td><td class="num">{{ \App\Support\Ui::mt($p->amount) }}</td></tr>
                    @empty
                        <tr><td colspan="3" class="sg-empty">Não há multas nem taxas pendentes. As multas entram na próxima factura do consumidor.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card">
            <div class="card-header">Ligações</div>
            @forelse ($connections as $c)
                <div class="px-4 py-3 {{ ! $loop->last ? 'border-bottom' : '' }}">
                    <div class="d-flex justify-content-between align-items-start gap-2">
                        <div>
                            <a href="{{ route('connections.show', $c) }}" class="fw-semibold text-decoration-none">{{ $c->connection_code }}</a>
                            <div class="text-muted small">{{ $c->address }}</div>
                        </div>
                        <span class="sg-pill {{ $connPill[$c->status] ?? 'off' }}">{{ ucfirst($c->status) }}</span>
                    </div>
                    @can('disconnections.create')
                        @if ($c->status === 'activa' && $overdue > 0)
                            <a href="{{ route('disconnections.create', ['connection' => $c->id]) }}" class="btn btn-sm btn-outline-danger mt-2">Ordenar corte</a>
                        @endif
                    @endcan
                </div>
            @empty
                <div class="sg-empty">Sem ligações.</div>
            @endforelse
        </div>
    </div>
</div>
@endsection
