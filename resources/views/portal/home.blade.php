@extends('layouts.app')

@section('title', 'O meu painel')

@php $connPill = ['activa' => 'ok', 'suspensa' => 'warn', 'cortada' => 'bad', 'inactiva' => 'off']; @endphp

@section('content')
<div class="sg-pagehead">
    <div>
        <h1>Olá, {{ $customer->full_name }}</h1>
        <p>Consumidor {{ $customer->customer_code }}</p>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="sg-tile {{ $balance > 0 ? 'is-debt' : '' }}">
            <div class="sg-tile-label">Valor em dívida</div>
            <div class="sg-tile-value">{{ \App\Support\Ui::num($balance) }} <small>MT</small></div>
            <div class="sg-tile-note">
                @if ($overdue > 0) {{ \App\Support\Ui::mt($overdue) }} já vencidos @elseif ($balance > 0) nada vencido @else Está tudo pago @endif
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="sg-tile">
            <div class="sg-tile-label">Próximo vencimento</div>
            <div class="sg-tile-value">{{ $next ? \App\Support\Ui::date($next->due_date) : '—' }}</div>
            <div class="sg-tile-note">{{ $next ? $next->invoice_number . ' · ' . \App\Support\Ui::mt($next->balance) : 'Sem facturas por pagar' }}</div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="sg-tile">
            <div class="sg-tile-label">Notificações por ler</div>
            <div class="sg-tile-value">{{ $unread }}</div>
            <div class="sg-tile-note"><a href="{{ route('portal.notifications') }}" class="text-decoration-none">Ver notificações</a></div>
        </div>
    </div>
</div>

@if ($overdue > 0)
    <div class="alert alert-warning"><i class="bi bi-exclamation-triangle-fill me-2"></i>Tem facturas vencidas. Regularize o pagamento para evitar multas e o corte do fornecimento.</div>
@endif

<div class="row g-3">
    <div class="col-lg-7">
        <div class="card mb-3">
            <div class="card-header">Última factura</div>
            <div class="card-body p-4">
                @if ($lastInvoice)
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <a href="{{ route('portal.invoice', $lastInvoice) }}" class="fw-semibold text-decoration-none">{{ $lastInvoice->invoice_number }}</a>
                            <div class="text-muted small">{{ $lastInvoice->billing_period }} · consumo {{ \App\Support\Ui::m3($lastInvoice->consumption) }} · vence em {{ \App\Support\Ui::date($lastInvoice->due_date) }}</div>
                        </div>
                        <div class="text-end"><div class="fw-bold">{{ \App\Support\Ui::mt($lastInvoice->total_amount) }}</div>{!! \App\Support\Ui::pill('invoice', $lastInvoice->status) !!}</div>
                    </div>
                    <a href="{{ route('portal.invoice.pdf', $lastInvoice) }}" target="_blank" class="btn btn-sm btn-outline-primary mt-3"><i class="bi bi-printer me-1"></i>Descarregar factura</a>
                @else
                    <p class="text-muted mb-0">Ainda não tem facturas.</p>
                @endif
            </div>
        </div>

        <div class="card">
            <div class="card-header">Último pagamento</div>
            <div class="card-body p-4">
                @if ($lastPayment)
                    <div class="d-flex justify-content-between">
                        <div><span class="fw-semibold">{{ $lastPayment->payment_number }}</span>
                            <div class="text-muted small">{{ \App\Support\Ui::date($lastPayment->payment_date, 'd/m/Y H:i') }} · {{ $lastPayment->payment_method }}</div></div>
                        <div class="fw-bold">{{ \App\Support\Ui::mt($lastPayment->amount) }}</div>
                    </div>
                @else
                    <p class="text-muted mb-0">Ainda não tem pagamentos registados.</p>
                @endif
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card">
            <div class="card-header">As minhas ligações</div>
            @forelse ($connections as $c)
                <div class="px-4 py-3 {{ ! $loop->last ? 'border-bottom' : '' }}">
                    <div class="d-flex justify-content-between align-items-start gap-2">
                        <div>
                            <span class="fw-semibold">{{ $c->connection_code }}</span>
                            <div class="text-muted small">{{ $c->address }}</div>
                            <div class="small mt-1">{{ $c->activeMeter ? 'Contador ' . $c->activeMeter->meter_number : 'Sem contador instalado' }}</div>
                        </div>
                        <span class="sg-pill {{ $connPill[$c->status] ?? 'off' }}">{{ ucfirst($c->status) }}</span>
                    </div>
                </div>
            @empty
                <div class="sg-empty">Ainda não tem ligações registadas.</div>
            @endforelse
        </div>
    </div>
</div>
@endsection
