@extends('layouts.app')

@section('title', 'As minhas facturas')

@section('content')
<div class="sg-pagehead">
    <div>
        <h1>As minhas facturas</h1>
        <p>Consulte e descarregue as suas facturas.</p>
    </div>
</div>

<form method="GET" class="row g-2 mb-3">
    <div class="col-8 col-md-4">
        <select name="status" class="form-select" aria-label="Estado">
            <option value="">Todas</option>
            @foreach ($statuses as $k => $l) <option value="{{ $k }}" @selected(request('status') === $k)>{{ $l }}</option> @endforeach
        </select>
    </div>
    <div class="col-4 col-md-2 d-grid"><button class="btn btn-outline-primary" type="submit">Filtrar</button></div>
</form>

<div class="card">
    <div class="table-responsive">
        <table class="table">
            <thead><tr><th>Factura</th><th>Período</th><th>Vencimento</th><th class="num">Total</th><th class="num">Em dívida</th><th>Estado</th><th></th></tr></thead>
            <tbody>
            @forelse ($invoices as $i)
                <tr>
                    <td class="fw-semibold text-nowrap"><a href="{{ route('portal.invoice', $i) }}" class="text-decoration-none">{{ $i->invoice_number }}</a></td>
                    <td>{{ $i->billing_period }}</td>
                    <td class="text-nowrap">{{ \App\Support\Ui::date($i->due_date) }}</td>
                    <td class="num">{{ \App\Support\Ui::mt($i->total_amount) }}</td>
                    <td class="num fw-semibold">{{ \App\Support\Ui::mt($i->balance) }}</td>
                    <td>{!! \App\Support\Ui::pill('invoice', $i->status) !!}</td>
                    <td class="text-end"><a href="{{ route('portal.invoice.pdf', $i) }}" target="_blank" class="btn btn-sm btn-outline-secondary"><i class="bi bi-printer"></i></a></td>
                </tr>
            @empty
                <tr><td colspan="7" class="sg-empty">Não há facturas.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-3">{{ $invoices->links() }}</div>
@endsection
