@extends('layouts.guest')

@section('title', 'Entrar')

@section('content')
<div class="sg-auth">
    <section class="sg-auth-art" aria-hidden="true">
        <div class="sg-brand p-0">
            <img src="{{ asset('images/logo.svg') }}" alt="">
            <span><strong>{{ \App\Models\Setting::get('brand.name') }}</strong><small>{{ \App\Models\Setting::get('brand.tagline') }}</small></span>
        </div>

        <div>
            <h2>Da leitura ao recibo, cada metro cúbico contado.</h2>
            <div class="sg-odo">
                <span>0</span><span>0</span><span>4</span><span>2</span><span>7</span>
                <span class="dec">3</span><span class="dec">8</span>
                <em>m³</em>
            </div>
        </div>

        <div></div>
    </section>

    <section class="sg-auth-form">
        <div class="sg-auth-box">
            <div class="d-lg-none d-flex align-items-center gap-2 mb-4">
                <img src="{{ asset('images/logo.svg') }}" alt="" width="34" height="34">
                <strong class="fs-5">{{ \App\Models\Setting::get('brand.name') }}</strong>
            </div>

            <h1>Entrar no sistema</h1>
            <p class="text-muted mb-4">Use o email e a palavra-passe da sua conta.</p>

            <form method="POST" action="{{ route('login.store') }}" novalidate>
                @csrf

                @error('email')
                    <div class="alert alert-danger py-2 small" role="alert">{{ $message }}</div>
                @enderror

                <div class="mb-3">
                    <label for="email" class="form-label">Email</label>
                    <input id="email" name="email" type="email" value="{{ old('email') }}"
                           class="form-control form-control-lg @error('email') is-invalid @enderror"
                           autocomplete="username" autofocus required>
                </div>

                <div class="mb-3" x-data="{ show: false }">
                    <label for="password" class="form-label">Palavra-passe</label>
                    <div class="input-group input-group-lg">
                        <input id="password" name="password" :type="show ? 'text' : 'password'"
                               class="form-control @error('password') is-invalid @enderror"
                               autocomplete="current-password" required>
                        <button class="btn btn-outline-secondary" type="button" @click="show = !show" :aria-label="show ? 'Ocultar palavra-passe' : 'Mostrar palavra-passe'">
                            <i class="bi" :class="show ? 'bi-eye-slash' : 'bi-eye'"></i>
                        </button>
                    </div>
                    @error('password') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                </div>

                <div class="form-check mb-4">
                    <input class="form-check-input" type="checkbox" name="remember" id="remember">
                    <label class="form-check-label" for="remember">Manter sessão iniciada</label>
                </div>

                <button class="btn btn-primary btn-lg w-100" type="submit">Entrar</button>
            </form>
        </div>
    </section>
</div>
<script src="https://cdn.jsdelivr.net/npm/alpinejs@3.14.1/dist/cdn.min.js" defer></script>
@endsection
