@extends('layouts.app')

@section('title', 'Restabelecimentos')

@section('content')
<div class="sg-pagehead">
    <div>
        <h1>Restabelecimentos</h1>
        <p>Ligações cortadas que voltaram a ter água.</p>
    </div>
    @can('reconnections.create')
        <a href="{{ route('reconnections.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i>Restabelecer ligação</a>
    @endcan
</div>

<form method="GET" class="row g-2 mb-3">
    <div class="col-md-8"><input type="search" name="q" value="{{ request('q') }}" class="form-control" placeholder="Código da ligação ou consumidor"></div>
    <div class="col-md-4 d-grid"><button class="btn btn-outline-primary" type="submit">Filtrar</button></div>
</form>

<div class="card">
    <div class="table-responsive">
        <table class="table">
            <thead><tr><th>Ligação</th><th>Consumidor</th><th>Restabelecida em</th><th>Por</th><th class="num">Dívida na altura</th><th class="num">Taxa</th><th></th></tr></thead>
            <tbody>
            @forelse ($items as $r)
                <tr>
                    <td class="fw-semibold">{{ $r->connection?->connection_code }}</td>
                    <td>{{ $r->customer?->full_name }}</td>
                    <td class="text-nowrap">{{ \App\Support\Ui::date($r->executed_at, 'd/m/Y') }}</td>
                    <td>{{ $r->executor?->name ?? '—' }}</td>
                    <td class="num">{{ \App\Support\Ui::mt($r->debt_at_reconnection) }}@if ($r->authorized_with_debt)<div class="small text-warning-emphasis" title="{{ $r->authorization_reason }}">autorizado com dívida</div>@endif</td>
                    <td class="num">{{ \App\Support\Ui::mt($r->fee_amount) }}</td>
                    <td class="text-end">@if ($r->photo_path)<a href="{{ route('reconnections.photo', $r) }}" target="_blank" class="btn btn-sm btn-outline-secondary"><i class="bi bi-image"></i></a>@endif</td>
                </tr>
            @empty
                <tr><td colspan="7" class="sg-empty">Ainda não há restabelecimentos.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-3">{{ $items->links() }}</div>
@endsection
