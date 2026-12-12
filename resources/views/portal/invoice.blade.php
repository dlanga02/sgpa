@extends('layouts.app')

@section('title', 'Factura ' . $invoice->invoice_number)

@section('content')
<div class="sg-pagehead">
    <div>
        <h1>Factura {{ $invoice->invoice_number }}</h1>
        <p>{!! \App\Support\Ui::pill('invoice', $invoice->status) !!} · período {{ $invoice->billing_period }} · vence em {{ \App\Support\Ui::date($invoice->due_date) }}</p>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('portal.invoices') }}" class="btn btn-outline-secondary">Voltar</a>
        <a href="{{ route('portal.invoice.pdf', $invoice) }}" target="_blank" class="btn btn-primary"><i class="bi bi-printer me-1"></i>Descarregar</a>
    </div>
</div>

<div class="card" style="max-width: 900px;">
    <div class="card-body p-4 border-bottom small">
        Leitura anterior <strong>{{ \App\Support\Ui::num($invoice->reading?->previous_reading ?? 0, 3) }} m³</strong> ·
        leitura actual <strong>{{ \App\Support\Ui::num($invoice->reading?->current_reading ?? 0, 3) }} m³</strong> ·
        consumo <strong>{{ \App\Support\Ui::m3($invoice->consumption) }}</strong>
        @if ($invoice->connection) · ligação {{ $invoice->connection->connection_code }} @endif
    </div>
    <div class="table-responsive">
        <table class="table">
            <thead><tr><th>Descrição</th><th class="num">Quantidade</th><th class="num">Preço</th><th class="num">Valor</th></tr></thead>
            <tbody>
            @foreach ($invoice->items as $item)
                <tr>
                    <td>{{ $item->description }}</td>
                    <td class="num">{{ \App\Support\Ui::num($item->quantity, 3) }}</td>
                    <td class="num">{{ \App\Support\Ui::num($item->unit_price) }}</td>
                    <td class="num {{ $item->amount < 0 ? 'text-success' : '' }}">{{ \App\Support\Ui::num($item->amount) }}</td>
                </tr>
            @endforeach
            </tbody>
            <tfoot>
                <tr><td colspan="3" class="text-end text-muted">Total</td><td class="num fw-bold">{{ \App\Support\Ui::mt($invoice->total_amount) }}</td></tr>
                <tr><td colspan="3" class="text-end text-muted">Pago</td><td class="num">{{ \App\Support\Ui::mt($invoice->paid_amount) }}</td></tr>
                <tr><td colspan="3" class="text-end text-muted">Em dívida</td><td class="num fw-bold {{ $invoice->balance > 0 ? 'text-danger' : '' }}">{{ \App\Support\Ui::mt($invoice->balance) }}</td></tr>
            </tfoot>
        </table>
    </div>
</div>
@endsection
