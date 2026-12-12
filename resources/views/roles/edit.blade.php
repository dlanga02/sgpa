@extends('layouts.app')

@section('title', 'Perfil ' . $role->name)

@section('content')
<div class="sg-pagehead">
    <div>
        <h1>Perfil: {{ $role->name }}</h1>
        <p>{{ $locked ? 'Este perfil tem sempre acesso total e não pode ser alterado.' : 'Marque o que este perfil pode fazer em cada módulo.' }}</p>
    </div>
    <a href="{{ route('roles.index') }}" class="btn btn-outline-secondary">Voltar</a>
</div>

<form method="POST" action="{{ route('roles.update', $role) }}">
    @csrf @method('PUT')

    <div class="card">
        @foreach ($modules as $module => [$label, $moduleActions])
            <div class="sg-perm-row" x-data>
                <div class="sg-perm-name">{{ $label }}</div>
                <div class="d-flex flex-wrap gap-3">
                    @foreach ($moduleActions as $action)
                        @php $name = "$module.$action"; @endphp
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="permissions[]" value="{{ $name }}"
                                   id="p-{{ $module }}-{{ $action }}" @checked(in_array($name, $granted, true)) @disabled($locked)>
                            <label class="form-check-label" for="p-{{ $module }}-{{ $action }}">{{ $actions[$action] }}</label>
                        </div>
                    @endforeach
                </div>
            </div>
        @endforeach
    </div>

    @unless ($locked)
        <div class="mt-3 d-flex gap-2">
            <button type="submit" class="btn btn-primary">Guardar permissões</button>
            <a href="{{ route('roles.index') }}" class="btn btn-outline-secondary">Cancelar</a>
        </div>
    @endunless
</form>
@endsection
