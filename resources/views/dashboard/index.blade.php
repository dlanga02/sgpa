@extends('layouts.app')

@section('title', 'Painel')

@php
    $mt  = fn ($v) => number_format((float) $v, 2, ',', ' ');
    $int = fn ($v) => number_format((int) $v, 0, ',', ' ');
    $invoiceStatus = ['paga' => 'ok', 'pendente' => 'warn', 'parcial' => 'warn', 'vencida' => 'bad', 'anulada' => 'off'];
@endphp

@section('content')
<div class="sg-pagehead">
    <div>
        <h1>Painel</h1>
        <p>Situação de {{ now()->translatedFormat('F \d\e Y') }}.</p>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-6 col-xl-3">
        <div class="sg-tile">
            <div class="sg-tile-label">Valor facturado no mês</div>
            <div class="sg-tile-value">{{ $mt($stats['billed_month']) }} <small>MT</small></div>
            <div class="sg-tile-note">{{ $int($stats['invoices_month']) }} facturas emitidas</div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="sg-tile">
            <div class="sg-tile-label">Valor recebido no mês</div>
            <div class="sg-tile-value">{{ $mt($stats['received_month']) }} <small>MT</small></div>
            <div class="sg-tile-note">Pagamentos confirmados</div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="sg-tile is-debt">
            <div class="sg-tile-label">Dívida total</div>
            <div class="sg-tile-value">{{ $mt($stats['debt_total']) }} <small>MT</small></div>
            <div class="sg-tile-note">{{ $int($stats['debtors']) }} consumidores devedores</div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="sg-tile">
            <div class="sg-tile-label">Consumidores activos</div>
            <div class="sg-tile-value">{{ $int($stats['customers_active']) }}</div>
            <div class="sg-tile-note">de {{ $int($stats['customers']) }} registados · {{ $int($stats['connections']) }} ligações</div>
        </div>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-lg-8">
        <div class="card h-100">
            <div class="card-header">Receita dos últimos 6 meses</div>
            <div class="card-body"><canvas id="revenueChart" height="110" aria-label="Gráfico de receita mensal" role="img"></canvas></div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card h-100">
            <div class="card-header">Este mês</div>
            <div class="card-body py-2">
                <div class="d-flex justify-content-between py-2 border-bottom"><span class="text-muted">Leituras registadas</span><strong class="num">{{ $int($stats['readings_month']) }}</strong></div>
                <div class="d-flex justify-content-between py-2 border-bottom"><span class="text-muted">Leituras pendentes</span><strong class="num"><a href="{{ route('readings.pending') }}" class="text-decoration-none">{{ $int($stats['readings_pending']) }}</a></strong></div>
                <div class="d-flex justify-content-between py-2 border-bottom"><span class="text-muted">Leituras anormais</span><strong class="num text-danger">{{ $int($stats['readings_abnormal']) }}</strong></div>
                <div class="d-flex justify-content-between py-2 border-bottom"><span class="text-muted">Facturas emitidas</span><strong class="num">{{ $int($stats['invoices_month']) }}</strong></div>
                <div class="d-flex justify-content-between py-2 border-bottom"><span class="text-muted">Facturas vencidas</span><strong class="num text-danger">{{ $int($stats['invoices_overdue']) }}</strong></div>
                <div class="d-flex justify-content-between py-2 border-bottom"><span class="text-muted">Consumidores devedores</span><strong class="num">{{ $int($stats['debtors']) }}</strong></div>
                <div class="d-flex justify-content-between py-2 border-bottom"><span class="text-muted">Cortes por executar</span><strong class="num">{{ $int($stats['cuts_pending']) }}</strong></div>
                <div class="d-flex justify-content-between py-2 border-bottom"><span class="text-muted">Ligações cortadas</span><strong class="num">{{ $int($stats['connections_cut']) }}</strong></div>
                <div class="d-flex justify-content-between py-2"><span class="text-muted">Reclamações abertas</span><strong class="num">{{ $int($stats['complaints_open']) }}</strong></div>
            </div>
        </div>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header">Últimas facturas</div>
            <div class="table-responsive">
                <table class="table">
                    <thead><tr><th>Factura</th><th>Consumidor</th><th class="num">Total (MT)</th><th>Estado</th></tr></thead>
                    <tbody>
                    @forelse ($latestInvoices as $inv)
                        <tr>
                            <td>{{ $inv->invoice_number }}</td>
                            <td>{{ $inv->full_name }}</td>
                            <td class="num">{{ $mt($inv->total_amount) }}</td>
                            <td><span class="sg-pill {{ $invoiceStatus[$inv->status] ?? 'off' }}">{{ ucfirst($inv->status) }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="sg-empty">Ainda não há facturas emitidas.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header">Últimos pagamentos</div>
            <div class="table-responsive">
                <table class="table">
                    <thead><tr><th>Pagamento</th><th>Consumidor</th><th class="num">Valor (MT)</th><th>Método</th></tr></thead>
                    <tbody>
                    @forelse ($latestPayments as $pay)
                        <tr>
                            <td>{{ $pay->payment_number }}</td>
                            <td>{{ $pay->full_name }}</td>
                            <td class="num">{{ $mt($pay->amount) }}</td>
                            <td>{{ ucfirst($pay->payment_method) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="sg-empty">Ainda não há pagamentos registados.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script>
    new Chart(document.getElementById('revenueChart'), {
        type: 'bar',
        data: {
            labels: @json($chart['labels']),
            datasets: [{
                label: 'Receita (MT)',
                data: @json($chart['values']),
                backgroundColor: '#1A9BAA',
                borderRadius: 4,
                maxBarThickness: 44
            }]
        },
        options: {
            plugins: { legend: { display: false } },
            scales: {
                x: { grid: { display: false } },
                y: { beginAtZero: true, grid: { color: '#E3ECEF' } }
            }
        }
    });
</script>
@endpush
