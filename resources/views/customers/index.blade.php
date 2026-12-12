@extends('layouts.app')

@section('title', 'Consumidores')

@php $pill = ['activo' => 'ok', 'suspenso' => 'warn', 'inactivo' => 'off']; @endphp

@section('content')
<div class="sg-pagehead">
    <div>
        <h1>Consumidores</h1>
        <p>{{ $customers->total() }} {{ $customers->total() === 1 ? 'consumidor encontrado' : 'consumidores encontrados' }}.</p>
    </div>
    @can('customers.create')
        <a href="{{ route('customers.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i>Novo consumidor</a>
    @endcan
</div>

<form method="GET" class="row g-2 mb-3">
    <div class="col-md-5">
        <input type="search" name="q" value="{{ request('q') }}" class="form-control" placeholder="Nome, código, NUIT, documento ou telefone">
    </div>
    <div class="col-6 col-md-3">
        <select name="neighborhood" class="form-select" aria-label="Bairro">
            <option value="">Todos os bairros</option>
            @foreach ($neighborhoods as $n)
                <option value="{{ $n }}" @selected(request('neighborhood') === $n)>{{ $n }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-6 col-md-2">
        <select name="status" class="form-select" aria-label="Estado">
            <option value="">Todos os estados</option>
            @foreach ($statuses as $key => $label)
                <option value="{{ $key }}" @selected(request('status') === $key)>{{ $label }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-2 d-grid"><button class="btn btn-outline-primary" type="submit">Filtrar</button></div>
</form>

<div class="card">
    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr><th>Código</th><th>Consumidor</th><th>Contacto</th><th>Bairro</th><th>Estado</th><th class="text-end">Acções</th></tr>
            </thead>
            <tbody>
            @forelse ($customers as $c)
                <tr>
                    <td class="text-nowrap fw-semibold">{{ $c->customer_code }}</td>
                    <td>
                        <a href="{{ route('customers.show', $c) }}" class="fw-semibold text-decoration-none">{{ $c->full_name }}</a>
                        @if ($c->nuit) <div class="text-muted small">NUIT {{ $c->nuit }}</div> @endif
                    </td>
                    <td>{{ $c->phone ?: '—' }}</td>
                    <td>{{ $c->neighborhood ?: '—' }}</td>
                    <td><span class="sg-pill {{ $pill[$c->status] ?? 'off' }}">{{ $statuses[$c->status] ?? ucfirst($c->status) }}</span></td>
                    <td class="text-end text-nowrap">
                        <a href="{{ route('customers.show', $c) }}" class="btn btn-sm btn-outline-secondary">Ver</a>
                        @can('customers.edit')
                            <a href="{{ route('customers.edit', $c) }}" class="btn btn-sm btn-outline-primary">Editar</a>
                        @endcan
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="sg-empty">
                        @if (request()->hasAny(['q', 'status', 'neighborhood']))
                            Nenhum consumidor corresponde a esta pesquisa.
                        @else
                            Ainda não há consumidores. Comece por registar o primeiro.
                        @endif
                    </td>
                </tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="mt-3">{{ $customers->links() }}</div>
@endsection
