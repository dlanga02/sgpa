@extends('layouts.app')

@section('title', 'Utilizadores')

@section('content')
<div class="sg-pagehead">
    <div>
        <h1>Utilizadores</h1>
        <p>Quem tem acesso ao sistema e com que perfil.</p>
    </div>
    @can('users.create')
        <a href="{{ route('users.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i>Novo utilizador</a>
    @endcan
</div>

<form method="GET" class="row g-2 mb-3">
    <div class="col-md-5">
        <input type="search" name="q" value="{{ request('q') }}" class="form-control" placeholder="Pesquisar por nome ou email">
    </div>
    <div class="col-6 col-md-3">
        <select name="role" class="form-select" aria-label="Perfil">
            <option value="">Todos os perfis</option>
            @foreach ($roles as $r)
                <option value="{{ $r }}" @selected(request('role') === $r)>{{ $r }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-6 col-md-2">
        <select name="status" class="form-select" aria-label="Estado">
            <option value="">Todos</option>
            <option value="1" @selected(request('status') === '1')>Activos</option>
            <option value="0" @selected(request('status') === '0')>Desactivados</option>
        </select>
    </div>
    <div class="col-md-2 d-grid"><button class="btn btn-outline-primary" type="submit">Filtrar</button></div>
</form>

<div class="card">
    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr><th>Nome</th><th>Perfil</th><th>Estado</th><th>Último acesso</th><th class="text-end">Acções</th></tr>
            </thead>
            <tbody>
            @forelse ($users as $u)
                <tr>
                    <td>
                        <div class="fw-semibold">{{ $u->name }}</div>
                        <div class="text-muted small">{{ $u->email }}</div>
                    </td>
                    <td>{{ $u->getRoleNames()->first() ?? '—' }}</td>
                    <td>
                        @if ($u->is_active)
                            <span class="sg-pill ok">Activo</span>
                        @else
                            <span class="sg-pill off">Desactivado</span>
                        @endif
                    </td>
                    <td class="text-muted small">{{ $u->last_login_at ? $u->last_login_at->format('d/m/Y H:i') : 'Nunca entrou' }}</td>
                    <td class="text-end">
                        @can('users.edit')
                            <a href="{{ route('users.edit', $u) }}" class="btn btn-sm btn-outline-primary">Editar</a>
                            @if (! $u->is(auth()->user()))
                                <form method="POST" action="{{ route('users.toggle', $u) }}" class="d-inline"
                                      onsubmit="return confirm('{{ $u->is_active ? 'Desactivar' : 'Activar' }} a conta de {{ e($u->name) }}?')">
                                    @csrf @method('PATCH')
                                    <button class="btn btn-sm {{ $u->is_active ? 'btn-outline-danger' : 'btn-outline-secondary' }}" type="submit">
                                        {{ $u->is_active ? 'Desactivar' : 'Activar' }}
                                    </button>
                                </form>
                            @endif
                        @endcan
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="sg-empty">Nenhum utilizador encontrado com estes filtros.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="mt-3">{{ $users->links() }}</div>
@endsection
