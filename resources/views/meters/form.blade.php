@extends('layouts.app')

@php $editing = $meter->exists; @endphp

@section('title', $editing ? 'Editar contador' : 'Novo contador')

@section('content')
<div class="sg-pagehead">
    <div>
        <h1>{{ $editing ? 'Editar contador' : 'Novo contador' }}</h1>
        <p>{{ $editing ? 'Contador ' . $meter->meter_number : 'Registe o contador e, se já vai ser instalado, escolha a ligação.' }}</p>
    </div>
    <a href="{{ $editing ? route('meters.show', $meter) : route('meters.index') }}" class="btn btn-outline-secondary">Voltar</a>
</div>

<form method="POST" action="{{ $editing ? route('meters.update', $meter) : route('meters.store') }}" novalidate>
    @csrf
    @if ($editing) @method('PUT') @endif

    <div class="card mb-3" style="max-width: 900px;">
        <div class="card-header">Dados do contador</div>
        <div class="card-body p-4">
            <div class="row g-3">
                <div class="col-md-4">
                    <label for="meter_number" class="form-label">Número do contador</label>
                    <input id="meter_number" name="meter_number" value="{{ old('meter_number', $meter->meter_number) }}" class="form-control @error('meter_number') is-invalid @enderror" required autofocus>
                    @error('meter_number') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-md-4">
                    <label for="brand" class="form-label">Marca</label>
                    <input id="brand" name="brand" value="{{ old('brand', $meter->brand) }}" class="form-control @error('brand') is-invalid @enderror">
                    @error('brand') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-md-4">
                    <label for="model" class="form-label">Modelo</label>
                    <input id="model" name="model" value="{{ old('model', $meter->model) }}" class="form-control @error('model') is-invalid @enderror">
                    @error('model') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-md-6">
                    <label for="serial_number" class="form-label">Número de série</label>
                    <input id="serial_number" name="serial_number" value="{{ old('serial_number', $meter->serial_number) }}" class="form-control @error('serial_number') is-invalid @enderror">
                    @error('serial_number') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-md-6">
                    <label for="initial_reading" class="form-label">Leitura inicial (m³)</label>
                    <input id="initial_reading" name="initial_reading" inputmode="decimal" value="{{ old('initial_reading', $meter->initial_reading ?? 0) }}" class="form-control @error('initial_reading') is-invalid @enderror">
                    <div class="form-text">Leitura do mostrador no momento da instalação. Um contador novo começa em 0.</div>
                    @error('initial_reading') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                </div>
            </div>
        </div>
    </div>

    @unless ($editing)
        <div class="card mb-3" style="max-width: 900px;">
            <div class="card-header">Instalação</div>
            <div class="card-body p-4">
                <div class="row g-3">
                    <div class="col-12">
                        <label class="form-label">Ligação <span class="text-muted fw-normal">(deixe em branco para guardar em stock)</span></label>
                        @include('partials.lookup', [
                            'name'        => 'connection_id',
                            'url'         => route('connections.lookup'),
                            'selected'    => $selected,
                            'placeholder' => 'Pesquise por código da ligação, endereço ou consumidor',
                            'invalid'     => $errors->has('connection_id'),
                        ])
                        @error('connection_id') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-md-4">
                        <label for="installation_date" class="form-label">Data de instalação</label>
                        <input id="installation_date" type="date" name="installation_date" max="{{ now()->toDateString() }}"
                               value="{{ old('installation_date', $meter->installation_date?->toDateString()) }}"
                               class="form-control @error('installation_date') is-invalid @enderror">
                        @error('installation_date') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-md-8 d-flex align-items-end">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="replace_current" value="1" id="replace_current" @checked(old('replace_current', request()->boolean('replace')))>
                            <label class="form-check-label" for="replace_current">
                                Substituir o contador actual da ligação
                                <span class="d-block text-muted small">O contador antigo é retirado e fica guardado no histórico.</span>
                            </label>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endunless

    <div class="d-flex gap-2">
        <button type="submit" class="btn btn-primary">{{ $editing ? 'Guardar alterações' : 'Registar contador' }}</button>
        <a href="{{ $editing ? route('meters.show', $meter) : route('meters.index') }}" class="btn btn-outline-secondary">Cancelar</a>
    </div>
</form>
@endsection
