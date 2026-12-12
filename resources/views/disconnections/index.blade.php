@extends('layouts.app')

@section('title', 'Cortes')

@section('content')
<div class="sg-pagehead">
    <div>
        <h1>Cortes</h1>
        <p>Ordens de corte e a sua execução. O histórico nunca se apaga.</p>
    </div>
    @can('disconnections.create')
        <a href="{{ route('disconnections.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i>Nova ordem de corte</a>
    @endcan
</div>

<form method="GET" class="row g-2 mb-3">
    <div class="col-md-6"><input type="search" name="q" value="{{ request('q') }}" class="form-control" placeholder="Código da ligação ou consumidor"></div>
    <div class="col-6 col-md-3">
        <select name="status" class="form-select" aria-label="Estado">
            <option value="">Todos os estados</option>
            @foreach (['ordenado' => 'Ordenado', 'executado' => 'Executado', 'cancelado' => 'Cancelado'] as $k => $l)
                <option value="{{ $k }}" @selected(request('status') === $k)>{{ $l }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-6 col-md-3 d-grid"><button class="btn btn-outline-primary" type="submit">Filtrar</button></div>
</form>

<div class="card">
    <div class="table-responsive">
        <table class="table">
            <thead><tr><th>Ligação</th><th>Consumidor</th><th>Motivo</th><th>Ordenado em</th><th class="num">Dívida</th><th>Estado</th><th class="text-end"></th></tr></thead>
            <tbody>
            @forelse ($items as $d)
                <tr>
                    <td class="fw-semibold">{{ $d->connection?->connection_code }}</td>
                    <td>{{ $d->customer?->full_name }}</td>
                    <td>{{ \App\Models\Disconnection::REASONS[$d->reason_type] ?? $d->reason_type }}</td>
                    <td class="text-nowrap">{{ \App\Support\Ui::date($d->created_at, 'd/m/Y') }}</td>
                    <td class="num">{{ \App\Support\Ui::mt($d->debt_at_order) }}</td>
                    <td>{!! \App\Support\Ui::pill('disconnection', $d->status) !!}@if ($d->reconnection)<span class="sg-pill ok ms-1">Restabelecida</span>@endif</td>
                    <td class="text-end"><a href="{{ route('disconnections.show', $d) }}" class="btn btn-sm btn-outline-secondary">Ver</a></td>
                </tr>
            @empty
                <tr><td colspan="7" class="sg-empty">Não há ordens de corte.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-3">{{ $items->links() }}</div>
@endsection
