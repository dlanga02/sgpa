@extends('layouts.app')

@php
    $editing = $user->exists;
    $isSelf  = $editing && $user->is(auth()->user());
    $current = old('role', $user->exists ? $user->getRoleNames()->first() : null);
@endphp

@section('title', $editing ? 'Editar utilizador' : 'Novo utilizador')

@section('content')
<div class="sg-pagehead">
    <div>
        <h1>{{ $editing ? 'Editar utilizador' : 'Novo utilizador' }}</h1>
        <p>{{ $editing ? $user->email : 'Preencha os dados de acesso e escolha o perfil.' }}</p>
    </div>
    <a href="{{ route('users.index') }}" class="btn btn-outline-secondary">Voltar</a>
</div>

<div class="card" style="max-width: 720px;">
    <div class="card-body p-4">
        <form method="POST" action="{{ $editing ? route('users.update', $user) : route('users.store') }}" novalidate>
            @csrf
            @if ($editing) @method('PUT') @endif

            <div class="row g-3">
                <div class="col-md-6">
                    <label for="name" class="form-label">Nome completo</label>
                    <input id="name" name="name" value="{{ old('name', $user->name) }}" class="form-control @error('name') is-invalid @enderror" required>
                    @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-md-6">
                    <label for="email" class="form-label">Email</label>
                    <input id="email" type="email" name="email" value="{{ old('email', $user->email) }}" class="form-control @error('email') is-invalid @enderror" required>
                    @error('email') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-md-6">
                    <label for="phone" class="form-label">Telefone <span class="text-muted fw-normal">(opcional)</span></label>
                    <input id="phone" name="phone" value="{{ old('phone', $user->phone) }}" class="form-control @error('phone') is-invalid @enderror">
                    @error('phone') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-md-6">
                    <label for="role" class="form-label">Perfil</label>
                    <select id="role" name="role" class="form-select @error('role') is-invalid @enderror" @disabled($isSelf)>
                        <option value="">Escolha um perfil</option>
                        @foreach ($roles as $r)
                            <option value="{{ $r }}" @selected($current === $r)>{{ $r }}</option>
                        @endforeach
                    </select>
                    @if ($isSelf) <div class="form-text">Não pode alterar o seu próprio perfil.</div> @endif
                    @error('role') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>

                <div class="col-md-6">
                    <label for="password" class="form-label">{{ $editing ? 'Nova palavra-passe' : 'Palavra-passe' }}</label>
                    <input id="password" type="password" name="password" autocomplete="new-password" class="form-control @error('password') is-invalid @enderror" {{ $editing ? '' : 'required' }}>
                    <div class="form-text">{{ $editing ? 'Deixe em branco para manter a actual. ' : '' }}Mínimo de 8 caracteres, com maiúsculas, minúsculas e números.</div>
                    @error('password') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                </div>
                <div class="col-md-6">
                    <label for="password_confirmation" class="form-label">Confirmar palavra-passe</label>
                    <input id="password_confirmation" type="password" name="password_confirmation" autocomplete="new-password" class="form-control">
                </div>

                <div class="col-12">
                    <div class="form-check form-switch">
                        <input type="hidden" name="is_active" value="0">
                        <input class="form-check-input" type="checkbox" role="switch" id="is_active" name="is_active" value="1"
                               @checked(old('is_active', $user->is_active ?? true)) @disabled($isSelf)>
                        <label class="form-check-label" for="is_active">Conta activa</label>
                    </div>
                </div>
            </div>

            <div class="mt-4 d-flex gap-2">
                <button type="submit" class="btn btn-primary">{{ $editing ? 'Guardar alterações' : 'Criar utilizador' }}</button>
                <a href="{{ route('users.index') }}" class="btn btn-outline-secondary">Cancelar</a>
            </div>
        </form>
    </div>
</div>
@endsection
