@extends('layouts.app')

@section('title', 'Perfis e permissões')

@section('content')
<div class="sg-pagehead">
    <div>
        <h1>Perfis e permissões</h1>
        <p>Defina o que cada perfil pode ver e fazer no sistema.</p>
    </div>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table">
            <thead><tr><th>Perfil</th><th class="num">Utilizadores</th><th class="num">Permissões</th><th class="text-end">Acções</th></tr></thead>
            <tbody>
            @foreach ($roles as $role)
                <tr>
                    <td class="fw-semibold">{{ $role->name }}</td>
                    <td class="num">{{ $role->users_count }}</td>
                    <td class="num">{{ $role->name === 'Super Administrador' ? $total : $role->permissions_count }} de {{ $total }}</td>
                    <td class="text-end">
                        <a href="{{ route('roles.edit', $role) }}" class="btn btn-sm btn-outline-primary">
                            {{ $role->name === 'Super Administrador' ? 'Ver' : 'Editar' }}
                        </a>
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection
