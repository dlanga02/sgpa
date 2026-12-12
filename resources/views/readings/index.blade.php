@extends('layouts.app')

@section('title', 'Leituras')

@section('content')
<div class="sg-pagehead">
    <div>
        <h1>Leituras</h1>
        <p>{{ $readings->total() }} {{ $readings->total() === 1 ? 'leitura' : 'leituras' }}.</p>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('readings.pending') }}" class="btn btn-outline-primary">Leituras pendentes</a>
        @can('readings.create')
            <a href="{{ route('readings.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i>Registar leitura</a>
        @endcan
    </div>
</div>

<form method="GET" class="row g-2 mb-3">
    <div class="col-md-4"><input type="search" name="q" value="{{ request('q') }}" class="form-control" placeholder="Ligação, consumidor ou contador"></div>
    <div class="col-6 col-md-2"><input type="month" name="period" value="{{ request('period') }}" class="form-control" aria-label="Período"></div>
    <div class="col-6 col-md-2">
        <select name="type" class="form-select" aria-label="Tipo">
            <option value="">Todos os tipos</option>
            @foreach (\App\Models\MeterReading::TYPES as $k => $l) <option value="{{ $k }}" @selected(request('type') === $k)>{{ $l }}</option> @endforeach
        </select>
    </div>
    <div class="col-6 col-md-2 d-flex align-items-center">
        <div class="form-check"><input class="form-check-input" type="checkbox" name="abnormal" value="1" id="abn" @checked(request()->boolean('abnormal'))><label class="form-check-label" for="abn">Só anormais</label></div>
    </div>
    <div class="col-6 col-md-2 d-grid"><button class="btn btn-outline-primary" type="submit">Filtrar</button></div>
</form>

<div class="card">
    <div class="table-responsive">
        <table class="table">
            <thead><tr><th>Data</th><th>Período</th><th>Ligação</th><th>Contador</th><th class="num">Anterior</th><th class="num">Actual</th><th class="num">Consumo</th><th>Estado</th></tr></thead>
            <tbody>
            @forelse ($readings as $r)
                <tr>
                    <td class="text-nowrap"><a href="{{ route('readings.show', $r) }}" class="text-decoration-none">{{ \App\Support\Ui::date($r->reading_date) }}</a></td>
                    <td>{{ $r->billing_period }}</td>
                    <td>{{ $r->connection?->connection_code }}<div class="text-muted small">{{ $r->connection?->customer?->full_name }}</div></td>
                    <td>{{ $r->meter?->meter_number }}</td>
                    <td class="num">{{ \App\Support\Ui::num($r->previous_reading, 3) }}</td>
                    <td class="num">{{ \App\Support\Ui::num($r->current_reading, 3) }}</td>
                    <td class="num fw-semibold">{{ \App\Support\Ui::num($r->consumption, 3) }}</td>
                    <td>
                        {!! \App\Support\Ui::pill('reading', $r->status) !!}
                        @if ($r->reading_type === 'estimada') <span class="sg-pill warn">Estimada</span> @endif
                        @if ($r->is_abnormal) <span class="sg-pill bad" title="{{ $r->abnormal_reason }}">Anormal</span> @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="8" class="sg-empty">Nenhuma leitura encontrada.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-3">{{ $readings->links() }}</div>
@endsection
