@extends('layouts.app')

@section('title', 'A minha conta')

@section('content')
<div class="sg-pagehead">
    <div>
        <h1>A minha conta</h1>
        <p>{{ $user->name }} · {{ $user->email }}</p>
    </div>
</div>

<div class="card" style="max-width: 520px;">
    <div class="card-header">Alterar palavra-passe</div>
    <div class="card-body p-4">
        <form method="POST" action="{{ route('profile.password') }}" novalidate>
            @csrf @method('PUT')

            <div class="mb-3">
                <label for="current_password" class="form-label">Palavra-passe actual</label>
                <input id="current_password" type="password" name="current_password" autocomplete="current-password" class="form-control @error('current_password') is-invalid @enderror" required>
                @error('current_password') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
            <div class="mb-3">
                <label for="password" class="form-label">Nova palavra-passe</label>
                <input id="password" type="password" name="password" autocomplete="new-password" class="form-control @error('password') is-invalid @enderror" required>
                <div class="form-text">Mínimo de 8 caracteres, com maiúsculas, minúsculas e números.</div>
                @error('password') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
            </div>
            <div class="mb-4">
                <label for="password_confirmation" class="form-label">Confirmar nova palavra-passe</label>
                <input id="password_confirmation" type="password" name="password_confirmation" autocomplete="new-password" class="form-control" required>
            </div>
            <button class="btn btn-primary" type="submit">Guardar palavra-passe</button>
        </form>
    </div>
</div>
@endsection
