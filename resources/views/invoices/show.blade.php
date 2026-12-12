@extends('layouts.app')

@section('title', 'Factura ' . $invoice->invoice_number)

@section('content')
<div class="sg-pagehead">
    <div>
        <h1>Factura {{ $invoice->invoice_number }}</h1>
        <p>{!! \App\Support\Ui::pill('invoice', $invoice->status) !!} · período {{ $invoice->billing_period }}</p>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('invoices.index') }}" class="btn btn-outline-secondary">Voltar</a>
        <a href="{{ route('invoices.pdf', $invoice) }}" target="_blank" class="btn btn-primary"><i class="bi bi-printer me-1"></i>PDF / imprimir</a>
    </div>
</div>

@if ($invoice->status === 'anulada')
    <div class="alert alert-secondary"><strong>Factura anulada</strong> em {{ \App\Support\Ui::date($invoice->cancelled_at, 'd/m/Y H:i') }}. Motivo: {{ $invoice->cancel_reason }}</div>
@endif

<div class="row g-3">
    <div class="col-lg-8">
        <div class="card mb-3">
            <div class="card-header">Linhas da factura</div>
            <div class="table-responsive">
                <table class="table">
                    <thead><tr><th>Descrição</th><th class="num">Quantidade</th><th class="num">Preço unitário</th><th class="num">Valor</th></tr></thead>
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
                        <tr><td colspan="3" class="text-end text-muted">Saldo</td><td class="num fw-bold {{ $invoice->balance > 0 ? 'text-danger' : '' }}">{{ \App\Support\Ui::mt($invoice->balance) }}</td></tr>
                    </tfoot>
                </table>
            </div>
        </div>

        <div class="card mb-3">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span>Pagamentos</span>
                @can('payments.create')
                    @if (in_array($invoice->status, ['pendente', 'parcial', 'vencida']))
                        <a href="{{ route('payments.create', ['customer' => $invoice->customer_id, 'invoice' => $invoice->id]) }}" class="btn btn-sm btn-primary">Registar pagamento</a>
                    @endif
                @endcan
            </div>
            <div class="table-responsive">
                <table class="table">
                    <thead><tr><th>Pagamento</th><th>Data</th><th>Estado</th><th class="num">Valor aplicado</th></tr></thead>
                    <tbody>
                    @forelse ($invoice->allocations as $a)
                        <tr>
                            <td><a href="{{ route('payments.show', $a->payment) }}" class="text-decoration-none fw-semibold">{{ $a->payment?->payment_number }}</a></td>
                            <td>{{ \App\Support\Ui::date($a->payment?->payment_date, 'd/m/Y H:i') }}</td>
                            <td>{!! \App\Support\Ui::pill('payment', $a->payment?->status) !!}</td>
                            <td class="num {{ $a->payment?->status === 'estornado' ? 'text-decoration-line-through text-muted' : '' }}">{{ \App\Support\Ui::mt($a->amount_allocated) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="sg-empty">Esta factura ainda não tem pagamentos.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>

    </div>

    <div class="col-lg-4">
        <div class="card mb-3">
            <div class="card-header">Consumidor</div>
            <div class="card-body p-4">
                <a href="{{ route('customers.show', $invoice->customer) }}" class="fw-semibold text-decoration-none">{{ $invoice->customer?->full_name }}</a>
                <div class="text-muted small">{{ $invoice->customer?->customer_code }}</div>
                @if ($invoice->connection)
                    <div class="mt-2 small">Ligação <a href="{{ route('connections.show', $invoice->connection) }}" class="text-decoration-none">{{ $invoice->connection->connection_code }}</a><br>{{ $invoice->connection->address }}</div>
                @endif
            </div>
        </div>

        <div class="card mb-3">
            <div class="card-header">Datas e consumo</div>
            <div class="card-body p-4 small">
                <div class="d-flex justify-content-between py-1"><span class="text-muted">Emissão</span><span>{{ \App\Support\Ui::date($invoice->issue_date) }}</span></div>
                <div class="d-flex justify-content-between py-1"><span class="text-muted">Vencimento</span><span>{{ \App\Support\Ui::date($invoice->due_date) }}</span></div>
                <div class="d-flex justify-content-between py-1"><span class="text-muted">Consumo</span><span>{{ \App\Support\Ui::m3($invoice->consumption) }}</span></div>
                @if ($invoice->reading)
                    <div class="d-flex justify-content-between py-1"><span class="text-muted">Leitura</span><a href="{{ route('readings.show', $invoice->reading) }}" class="text-decoration-none">{{ \App\Support\Ui::num($invoice->reading->previous_reading, 3) }} → {{ \App\Support\Ui::num($invoice->reading->current_reading, 3) }}</a></div>
                @endif
                <div class="d-flex justify-content-between py-1"><span class="text-muted">Emitida por</span><span>{{ $invoice->creator?->name ?? '—' }}</span></div>
            </div>
        </div>

        @can('invoices.cancel')
            @if ($invoice->status !== 'anulada')
                <div class="card">
                    <div class="card-header">Anular factura</div>
                    <div class="card-body p-4">
                        @if ($invoice->paid_amount > 0)
                            <p class="text-muted small mb-0">Esta factura já tem pagamentos. Estorne-os antes de a anular.</p>
                        @else
                            <form method="POST" action="{{ route('invoices.cancel', $invoice) }}" onsubmit="return confirm('Anular a factura {{ $invoice->invoice_number }}?')">
                                @csrf
                                <input name="cancel_reason" class="form-control mb-1 @error('cancel_reason') is-invalid @enderror" placeholder="Motivo da anulação" value="{{ old('cancel_reason') }}">
                                @error('cancel_reason') <div class="invalid-feedback d-block mb-1">{{ $message }}</div> @enderror
                                <button class="btn btn-outline-danger btn-sm mt-1" type="submit">Anular factura</button>
                            </form>
                        @endif
                    </div>
                </div>
            @endif
        @endcan
    </div>
</div>
@endsection
