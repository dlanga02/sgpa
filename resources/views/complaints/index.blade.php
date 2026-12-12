@extends('layouts.app')

@section('title', 'Reclamações')

@section('content')
<div class="sg-pagehead">
    <div>
        <h1>Reclamações</h1>
        <p>As abertas e em análise aparecem primeiro.</p>
    </div>
    @can('complaints.create')
        <a href="{{ route('complaints.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i>Nova reclamação</a>
    @endcan
</div>

<form method="GET" class="row g-2 mb-3">
    <div class="col-md-4"><input type="search" name="q" value="{{ request('q') }}" class="form-control" placeholder="Protocolo ou consumidor"></div>
    <div class="col-6 col-md-2">
        <select name="status" class="form-select" aria-label="Estado">
            <option value="">Todos os estados</option>
            @foreach (\App\Models\Complaint::STATUSES as $k => $l) <option value="{{ $k }}" @selected(request('status') === $k)>{{ $l }}</option> @endforeach
        </select>
    </div>
    <div class="col-6 col-md-3">
        <select name="type" class="form-select" aria-label="Tipo">
            <option value="">Todos os tipos</option>
            @foreach (\App\Models\Complaint::TYPES as $k => $l) <option value="{{ $k }}" @selected(request('type') === $k)>{{ $l }}</option> @endforeach
        </select>
    </div>
    <div class="col-6 col-md-2 d-flex align-items-center">
        <div class="form-check"><input class="form-check-input" type="checkbox" name="mine" value="1" id="mine" @checked(request()->boolean('mine'))><label class="form-check-label" for="mine">Atribuídas a mim</label></div>
    </div>
    <div class="col-6 col-md-1 d-grid"><button class="btn btn-outline-primary" type="submit">Filtrar</button></div>
</form>

<div class="card">
    <div class="table-responsive">
        <table class="table">
            <thead><tr><th>Protocolo</th><th>Consumidor</th><th>Tipo</th><th>Responsável</th><th>Registada em</th><th>Estado</th></tr></thead>
            <tbody>
            @forelse ($items as $c)
                <tr>
                    <td class="fw-semibold text-nowrap"><a href="{{ route('complaints.show', $c) }}" class="text-decoration-none">{{ $c->protocol }}</a></td>
                    <td>{{ $c->customer?->full_name }}<div class="text-muted small">{{ $c->customer?->customer_code }}</div></td>
                    <td>{{ \App\Models\Complaint::TYPES[$c->type] ?? $c->type }}@if ($c->source === 'portal') <span class="sg-pill ok ms-1">Portal</span>@endif</td>
                    <td>{{ $c->assignee?->name ?? '—' }}</td>
                    <td class="text-nowrap">{{ \App\Support\Ui::date($c->created_at, 'd/m/Y') }}</td>
                    <td>{!! \App\Support\Ui::pill('complaint', $c->status) !!}</td>
                </tr>
            @empty
                <tr><td colspan="6" class="sg-empty">Nenhuma reclamação encontrada.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-3">{{ $items->links() }}</div>
@endsection
