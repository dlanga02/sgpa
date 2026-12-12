@extends('layouts.app')

@section('title', 'Ligações de água')

@php $pill = ['activa' => 'ok', 'suspensa' => 'warn', 'cortada' => 'bad', 'inactiva' => 'off']; @endphp

@section('content')
<div class="sg-pagehead">
    <div>
        <h1>Ligações de água</h1>
        <p>{{ $connections->total() }} {{ $connections->total() === 1 ? 'ligação encontrada' : 'ligações encontradas' }}.</p>
    </div>
    @can('connections.create')
        <a href="{{ route('connections.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i>Nova ligação</a>
    @endcan
</div>

<form method="GET" class="row g-2 mb-3">
    <div class="col-md-4">
        <input type="search" name="q" value="{{ request('q') }}" class="form-control" placeholder="Código, endereço ou consumidor">
    </div>
    <div class="col-6 col-md-2">
        <select name="type" class="form-select" aria-label="Tipo">
            <option value="">Todos os tipos</option>
            @foreach ($types as $t) <option value="{{ $t }}" @selected(request('type') === $t)>{{ $t }}</option> @endforeach
        </select>
    </div>
    <div class="col-6 col-md-2">
        <select name="neighborhood" class="form-select" aria-label="Bairro">
            <option value="">Todos os bairros</option>
            @foreach ($neighborhoods as $n) <option value="{{ $n }}" @selected(request('neighborhood') === $n)>{{ $n }}</option> @endforeach
        </select>
    </div>
    <div class="col-6 col-md-2">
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
            <thead><tr><th>Código</th><th>Consumidor</th><th>Tipo</th><th>Bairro</th><th>Contador</th><th>Estado</th><th class="text-end">Acções</th></tr></thead>
            <tbody>
            @forelse ($connections as $c)
                <tr>
                    <td class="text-nowrap fw-semibold"><a href="{{ route('connections.show', $c) }}" class="text-decoration-none">{{ $c->connection_code }}</a></td>
                    <td>
                        @if ($c->customer)
                            <a href="{{ route('customers.show', $c->customer) }}" class="text-decoration-none">{{ $c->customer->full_name }}</a>
                            <div class="text-muted small">{{ $c->customer->customer_code }}</div>
                        @else — @endif
                    </td>
                    <td>{{ $c->connection_type }}</td>
                    <td>{{ $c->neighborhood ?: '—' }}</td>
                    <td>
                        @if ($c->activeMeter)
                            {{ $c->activeMeter->meter_number }}
                            @if ($c->activeMeter->status === 'avariado') <span class="sg-pill bad">Avariado</span> @endif
                        @else
                            <span class="sg-pill warn">Sem contador</span>
                        @endif
                    </td>
                    <td><span class="sg-pill {{ $pill[$c->status] ?? 'off' }}">{{ $statuses[$c->status] ?? ucfirst($c->status) }}</span></td>
                    <td class="text-end text-nowrap">
                        <a href="{{ route('connections.show', $c) }}" class="btn btn-sm btn-outline-secondary">Ver</a>
                        @can('connections.edit')
                            <a href="{{ route('connections.edit', $c) }}" class="btn btn-sm btn-outline-primary">Editar</a>
                        @endcan
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="sg-empty">
                    {{ request()->hasAny(['q', 'type', 'status', 'neighborhood']) ? 'Nenhuma ligação corresponde a esta pesquisa.' : 'Ainda não há ligações. Crie a primeira a partir de um consumidor.' }}
                </td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="mt-3">{{ $connections->links() }}</div>
@endsection
