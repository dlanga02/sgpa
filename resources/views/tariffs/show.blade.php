@extends('layouts.app')

@section('title', $tariff->name)

@section('content')
<div class="sg-pagehead">
    <div>
        <h1>{{ $tariff->name }}</h1>
        <p>{{ $tariff->tariff_type }} · {!! \App\Support\Ui::pill('tariff', $tariff->status) !!}</p>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('tariffs.index') }}" class="btn btn-outline-secondary">Voltar</a>
        @can('tariffs.edit') <a href="{{ route('tariffs.edit', $tariff) }}" class="btn btn-primary">Editar</a> @endcan
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-7">
        <div class="card mb-3">
            <div class="card-header">Condições</div>
            <div class="card-body p-4">
                <div class="row g-3">
                    <div class="col-sm-6"><div class="text-muted small">Modalidade</div><div>{{ $tariff->mode === 'unica' ? 'Preço único por faixa' : 'Progressiva por escalão' }}</div></div>
                    <div class="col-sm-6"><div class="text-muted small">Vigência</div><div>{{ \App\Support\Ui::date($tariff->effective_date) }} — {{ $tariff->expiry_date ? \App\Support\Ui::date($tariff->expiry_date) : 'sem fim' }}</div></div>
                    <div class="col-sm-6"><div class="text-muted small">Tarifa fixa mensal</div><div>{{ \App\Support\Ui::mt($tariff->fixed_fee) }}</div></div>
                    <div class="col-sm-6"><div class="text-muted small">Taxa de serviço</div><div>{{ \App\Support\Ui::mt($tariff->service_fee) }}</div></div>
                    <div class="col-sm-6"><div class="text-muted small">Consumo mínimo facturado</div><div>{{ $tariff->min_billable > 0 ? \App\Support\Ui::m3($tariff->min_billable) : 'Sem mínimo' }}</div></div>
                </div>
            </div>
        </div>
        <div class="card">
            <div class="card-header">Escalões</div>
            <div class="table-responsive">
                <table class="table">
                    <thead><tr><th>De (m³)</th><th>Até (m³)</th><th class="num">Preço por m³</th></tr></thead>
                    <tbody>
                    @foreach ($tariff->rules as $r)
                        <tr>
                            <td>{{ \App\Support\Ui::num($r->min_consumption, 3) }}</td>
                            <td>{{ $r->max_consumption === null ? 'em diante' : \App\Support\Ui::num($r->max_consumption, 3) }}</td>
                            <td class="num">{{ \App\Support\Ui::mt($r->price_per_m3) }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card">
            <div class="card-header">Simular consumo</div>
            <div class="card-body p-4">
                <form method="GET" class="d-flex gap-2 mb-3">
                    <input type="number" step="0.001" min="0" name="m3" value="{{ request('m3') }}" class="form-control" placeholder="Consumo em m³" aria-label="Consumo em m³">
                    <button class="btn btn-outline-primary" type="submit">Calcular</button>
                </form>

                @if ($simulation)
                    <table class="table table-sm">
                        <tbody>
                        @foreach ($simulation['lines'] as $line)
                            <tr><td>{{ $line['description'] }}</td><td class="num">{{ \App\Support\Ui::mt($line['amount']) }}</td></tr>
                        @endforeach
                        <tr class="fw-bold"><td>Total</td><td class="num">{{ \App\Support\Ui::mt($simulation['consumption_value'] + $simulation['fixed_fee'] + $simulation['service_fee']) }}</td></tr>
                        </tbody>
                    </table>
                    <p class="text-muted small mb-0">Para {{ \App\Support\Ui::m3($simulation['m3']) }}, sem multas nem descontos.</p>
                @else
                    <p class="text-muted small mb-0">Indique um consumo para ver como a tarifa seria aplicada.</p>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
