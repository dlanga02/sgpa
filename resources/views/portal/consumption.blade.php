@extends('layouts.app')

@section('title', 'O meu consumo')

@section('content')
<div class="sg-pagehead">
    <div>
        <h1>O meu consumo</h1>
        <p>Metros cúbicos registados nas leituras do seu contador.</p>
    </div>
    @if ($connections->count() > 1)
        <form method="GET">
            <select name="connection" class="form-select" onchange="this.form.submit()" aria-label="Ligação">
                @foreach ($connections as $c) <option value="{{ $c->id }}" @selected($current && $current->id === $c->id)>{{ $c->connection_code }} · {{ $c->address }}</option> @endforeach
            </select>
        </form>
    @endif
</div>

@if (! $current)
    <div class="card"><div class="sg-empty">Ainda não tem ligações registadas.</div></div>
@else
    <div class="card mb-3">
        <div class="card-header">Últimos meses · ligação {{ $current->connection_code }}</div>
        <div class="card-body">
            @if (count($values))
                <canvas id="consumptionChart" height="100" role="img" aria-label="Consumo por mês"></canvas>
            @else
                <div class="sg-empty">Ainda não há leituras registadas.</div>
            @endif
        </div>
    </div>

    <div class="card">
        <div class="table-responsive">
            <table class="table">
                <thead><tr><th>Período</th><th>Data da leitura</th><th class="num">Anterior</th><th class="num">Actual</th><th class="num">Consumo</th><th>Tipo</th></tr></thead>
                <tbody>
                @forelse ($readings as $r)
                    <tr>
                        <td>{{ $r->billing_period }}</td>
                        <td>{{ \App\Support\Ui::date($r->reading_date) }}</td>
                        <td class="num">{{ \App\Support\Ui::num($r->previous_reading, 3) }}</td>
                        <td class="num">{{ \App\Support\Ui::num($r->current_reading, 3) }}</td>
                        <td class="num fw-semibold">{{ \App\Support\Ui::num($r->consumption, 3) }} m³</td>
                        <td>{{ $r->reading_type === 'estimada' ? 'Estimada' : 'Real' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="sg-empty">Sem leituras.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endif
@endsection

@push('scripts')
@if (count($values))
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script>
    new Chart(document.getElementById('consumptionChart'), {
        type: 'bar',
        data: { labels: @json($labels), datasets: [{ label: 'Consumo (m³)', data: @json($values), backgroundColor: '#1A9BAA', borderRadius: 4, maxBarThickness: 44 }] },
        options: { plugins: { legend: { display: false } }, scales: { x: { grid: { display: false } }, y: { beginAtZero: true, grid: { color: '#E3ECEF' } } } }
    });
</script>
@endif
@endpush
