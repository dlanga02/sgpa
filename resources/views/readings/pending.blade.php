@extends('layouts.app')

@section('title', 'Leituras pendentes')

@section('content')
<div class="sg-pagehead">
    <div>
        <h1>Leituras pendentes</h1>
        <p>Ligações activas com contador e sem leitura válida em {{ $period }}: {{ $connections->total() }}.</p>
    </div>
    <a href="{{ route('readings.index') }}" class="btn btn-outline-secondary">Ver leituras</a>
</div>

<form method="GET" class="row g-2 mb-3">
    <div class="col-6 col-md-3"><input type="month" name="period" value="{{ $period }}" class="form-control" aria-label="Período"></div>
    <div class="col-6 col-md-4">
        <select name="neighborhood" class="form-select" aria-label="Bairro">
            <option value="">Todos os bairros</option>
            @foreach ($neighborhoods as $n) <option value="{{ $n }}" @selected(request('neighborhood') === $n)>{{ $n }}</option> @endforeach
        </select>
    </div>
    <div class="col-md-2 d-grid"><button class="btn btn-outline-primary" type="submit">Filtrar</button></div>
</form>

<div class="card">
    <div class="table-responsive">
        <table class="table">
            <thead><tr><th>Ligação</th><th>Consumidor</th><th>Bairro</th><th>Contador</th><th class="text-end">Acção</th></tr></thead>
            <tbody>
            @forelse ($connections as $c)
                <tr>
                    <td class="fw-semibold">{{ $c->connection_code }}</td>
                    <td>{{ $c->customer?->full_name }}<div class="text-muted small">{{ $c->address }}</div></td>
                    <td>{{ $c->neighborhood ?: '—' }}</td>
                    <td>{{ $c->activeMeter?->meter_number }}</td>
                    <td class="text-end">
                        @can('readings.create')
                            <a href="{{ route('readings.create', ['connection' => $c->id, 'period' => $period]) }}" class="btn btn-sm btn-primary">Registar leitura</a>
                        @endcan
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="sg-empty">Não há leituras pendentes neste período.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-3">{{ $connections->links() }}</div>
@endsection
