@extends('layouts.app')

@section('title', 'Contadores')

@php $pill = ['activo' => 'ok', 'avariado' => 'bad', 'em_stock' => 'warn', 'retirado' => 'off']; @endphp

@section('content')
<div class="sg-pagehead">
    <div>
        <h1>Contadores</h1>
        <p>{{ $meters->total() }} {{ $meters->total() === 1 ? 'contador encontrado' : 'contadores encontrados' }}. Os contadores retirados ficam sempre no histórico.</p>
    </div>
    @can('meters.create')
        <a href="{{ route('meters.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i>Novo contador</a>
    @endcan
</div>

<form method="GET" class="row g-2 mb-3">
    <div class="col-md-6">
        <input type="search" name="q" value="{{ request('q') }}" class="form-control" placeholder="Número, série, marca ou código da ligação">
    </div>
    <div class="col-6 col-md-4">
        <select name="status" class="form-select" aria-label="Estado">
            <option value="">Todos os estados</option>
            @foreach ($statuses as $k => $l) <option value="{{ $k }}" @selected(request('status') === $k)>{{ $l }}</option> @endforeach
        </select>
    </div>
    <div class="col-6 col-md-2 d-grid"><button class="btn btn-outline-primary" type="submit">Filtrar</button></div>
</form>

<div class="card">
    <div class="table-responsive">
        <table class="table">
            <thead><tr><th>Contador</th><th>Marca e modelo</th><th>Ligação</th><th>Instalado em</th><th>Estado</th><th class="text-end">Acções</th></tr></thead>
            <tbody>
            @forelse ($meters as $m)
                <tr>
                    <td class="text-nowrap fw-semibold"><a href="{{ route('meters.show', $m) }}" class="text-decoration-none">{{ $m->meter_number }}</a></td>
                    <td>{{ trim(($m->brand ?? '') . ' ' . ($m->model ?? '')) ?: '—' }}</td>
                    <td>
                        @if ($m->connection)
                            <a href="{{ route('connections.show', $m->connection) }}" class="text-decoration-none">{{ $m->connection->connection_code }}</a>
                            <div class="text-muted small">{{ $m->connection->customer?->full_name }}</div>
                        @else — @endif
                    </td>
                    <td>{{ $m->installation_date?->format('d/m/Y') ?? '—' }}</td>
                    <td><span class="sg-pill {{ $pill[$m->status] ?? 'off' }}">{{ $statuses[$m->status] ?? ucfirst($m->status) }}</span></td>
                    <td class="text-end text-nowrap">
                        <a href="{{ route('meters.show', $m) }}" class="btn btn-sm btn-outline-secondary">Ver</a>
                        @can('meters.edit')
                            <a href="{{ route('meters.edit', $m) }}" class="btn btn-sm btn-outline-primary">Editar</a>
                        @endcan
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="sg-empty">
                    {{ request()->hasAny(['q', 'status']) ? 'Nenhum contador corresponde a esta pesquisa.' : 'Ainda não há contadores. Registe o primeiro.' }}
                </td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="mt-3">{{ $meters->links() }}</div>
@endsection
