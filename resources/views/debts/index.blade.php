@extends('layouts.app')

@section('title', 'Dívidas')

@section('content')
<div class="sg-pagehead">
    <div>
        <h1>Dívidas e cobranças</h1>
        <p>Consumidores com facturas por pagar.</p>
    </div>
    @can('debts.manage')
        <form method="POST" action="{{ route('debts.process') }}" onsubmit="return confirm('Marcar as facturas vencidas e aplicar as multas por atraso?')">
            @csrf
            <button class="btn btn-outline-primary" type="submit"><i class="bi bi-arrow-repeat me-1"></i>Actualizar vencimentos e multas</button>
        </form>
    @endcan
</div>

<div class="row g-3 mb-4">
    <div class="col-md-4"><div class="sg-tile is-debt"><div class="sg-tile-label">Dívida total</div><div class="sg-tile-value">{{ \App\Support\Ui::num($summary['total']) }} <small>MT</small></div></div></div>
    <div class="col-md-4"><div class="sg-tile is-debt"><div class="sg-tile-label">Dívida vencida</div><div class="sg-tile-value">{{ \App\Support\Ui::num($summary['overdue']) }} <small>MT</small></div></div></div>
    <div class="col-md-4"><div class="sg-tile"><div class="sg-tile-label">Consumidores devedores</div><div class="sg-tile-value">{{ $summary['debtors'] }}</div></div></div>
</div>

<form method="GET" class="row g-2 mb-3">
    <div class="col-md-6"><input type="search" name="q" value="{{ request('q') }}" class="form-control" placeholder="Nome, código, NUIT ou telefone"></div>
    <div class="col-6 col-md-3 d-flex align-items-center">
        <div class="form-check"><input class="form-check-input" type="checkbox" name="overdue" value="1" id="ov" @checked(request()->boolean('overdue'))><label class="form-check-label" for="ov">Só facturas vencidas</label></div>
    </div>
    <div class="col-6 col-md-3 d-grid"><button class="btn btn-outline-primary" type="submit">Filtrar</button></div>
</form>

<div class="card">
    <div class="table-responsive">
        <table class="table">
            <thead><tr><th>Consumidor</th><th>Contacto</th><th class="num">Facturas</th><th>Mais antiga</th><th class="num">Vencido</th><th class="num">Total em dívida</th><th class="text-end">Acções</th></tr></thead>
            <tbody>
            @forelse ($rows as $r)
                @php $days = $r->oldest_due ? (int) \Carbon\Carbon::parse($r->oldest_due)->diffInDays(today(), false) : 0; @endphp
                <tr>
                    <td>
                        <a href="{{ route('debts.show', $r->customer_id) }}" class="fw-semibold text-decoration-none">{{ $r->customer?->full_name }}</a>
                        <div class="text-muted small">{{ $r->customer?->customer_code }} · {{ $r->customer?->neighborhood }}</div>
                    </td>
                    <td>{{ $r->customer?->phone ?: '—' }}</td>
                    <td class="num">{{ $r->invoices_count }}</td>
                    <td class="text-nowrap">{{ \Carbon\Carbon::parse($r->oldest_due)->format('d/m/Y') }}@if ($days > 0)<div class="small text-danger">{{ $days }} dias em atraso</div>@endif</td>
                    <td class="num {{ $r->overdue_total > 0 ? 'text-danger' : '' }}">{{ \App\Support\Ui::num($r->overdue_total) }}</td>
                    <td class="num fw-bold">{{ \App\Support\Ui::mt($r->total) }}</td>
                    <td class="text-end text-nowrap">
                        <a href="{{ route('debts.show', $r->customer_id) }}" class="btn btn-sm btn-outline-secondary">Ver</a>
                        @can('payments.create') <a href="{{ route('payments.create', ['customer' => $r->customer_id]) }}" class="btn btn-sm btn-outline-primary">Receber</a> @endcan
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="sg-empty">Não há dívidas por cobrar.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-3">{{ $rows->links() }}</div>
@endsection
