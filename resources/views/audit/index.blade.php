@extends('layouts.app')

@section('title', 'Auditoria')

@section('content')
<div class="sg-pagehead">
    <div>
        <h1>Auditoria</h1>
        <p>Registo de acessos e de operações críticas. Não se apaga nem se altera.</p>
    </div>
</div>

<form method="GET" class="row g-2 mb-3">
    <div class="col-md-3"><input type="search" name="action" value="{{ request('action') }}" class="form-control" placeholder="Acção (ex.: pagamento)"></div>
    <div class="col-6 col-md-2">
        <select name="entity" class="form-select" aria-label="Entidade">
            <option value="">Todas as entidades</option>
            @foreach ($entities as $e) <option value="{{ $e }}" @selected(request('entity') === $e)>{{ $e }}</option> @endforeach
        </select>
    </div>
    <div class="col-6 col-md-2">
        <select name="user" class="form-select" aria-label="Utilizador">
            <option value="">Todos os utilizadores</option>
            @foreach ($users as $u) <option value="{{ $u->id }}" @selected((string) request('user') === (string) $u->id)>{{ $u->name }}</option> @endforeach
        </select>
    </div>
    <div class="col-6 col-md-2"><input type="date" name="from" value="{{ request('from') }}" class="form-control" aria-label="De"></div>
    <div class="col-6 col-md-2"><input type="date" name="to" value="{{ request('to') }}" class="form-control" aria-label="Até"></div>
    <div class="col-md-1 d-grid"><button class="btn btn-outline-primary" type="submit">Filtrar</button></div>
</form>

<div class="card">
    <div class="table-responsive">
        <table class="table">
            <thead><tr><th>Data</th><th>Utilizador</th><th>Acção</th><th>Entidade</th><th>IP</th><th>Detalhes</th></tr></thead>
            <tbody>
            @forelse ($logs as $l)
                <tr>
                    <td class="text-nowrap">{{ \App\Support\Ui::date($l->created_at, 'd/m/Y H:i:s') }}</td>
                    <td>{{ $l->user?->name ?? 'Sistema' }}</td>
                    <td class="fw-semibold">{{ $l->action }}</td>
                    <td>{{ $l->entity }}@if ($l->entity_id) <span class="text-muted">#{{ $l->entity_id }}</span>@endif</td>
                    <td class="text-muted small">{{ $l->ip_address }}</td>
                    <td>
                        @if ($l->old_values || $l->new_values)
                            <details>
                                <summary class="small text-primary" style="cursor: pointer;">Ver</summary>
                                @if ($l->old_values) <div class="small text-muted mt-1">Antes</div><pre class="small mb-1" style="white-space: pre-wrap;">{{ json_encode($l->old_values, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT) }}</pre> @endif
                                @if ($l->new_values) <div class="small text-muted">Depois</div><pre class="small mb-0" style="white-space: pre-wrap;">{{ json_encode($l->new_values, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT) }}</pre> @endif
                            </details>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="sg-empty">Nenhum registo encontrado.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-3">{{ $logs->links() }}</div>
@endsection
