@extends('layouts.app')

@php $editing = $connection->exists; @endphp

@section('title', $editing ? 'Editar ligação' : 'Nova ligação')

@section('content')
<div class="sg-pagehead">
    <div>
        <h1>{{ $editing ? 'Editar ligação' : 'Nova ligação' }}</h1>
        <p>{{ $editing ? $connection->connection_code : 'O código da ligação é gerado automaticamente ao guardar.' }}</p>
    </div>
    <a href="{{ $editing ? route('connections.show', $connection) : route('connections.index') }}" class="btn btn-outline-secondary">Voltar</a>
</div>

<form method="POST" action="{{ $editing ? route('connections.update', $connection) : route('connections.store') }}" novalidate>
    @csrf
    @if ($editing) @method('PUT') @endif

    <div class="card mb-3" style="max-width: 900px;">
        <div class="card-header">Consumidor</div>
        <div class="card-body p-4">
            @if ($editing)
                <div class="fw-semibold">{{ $connection->customer?->full_name }}</div>
                <div class="text-muted small">{{ $connection->customer?->customer_code }} · o consumidor de uma ligação não se altera.</div>
            @else
                @include('partials.lookup', [
                    'name'        => 'customer_id',
                    'url'         => route('customers.lookup'),
                    'selected'    => $selected,
                    'placeholder' => 'Pesquise por nome, código, NUIT ou telefone',
                    'invalid'     => $errors->has('customer_id'),
                ])
                @error('customer_id') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
            @endif
        </div>
    </div>

    <div class="card mb-3" style="max-width: 900px;">
        <div class="card-header">Dados da ligação</div>
        <div class="card-body p-4">
            <div class="row g-3">
                <div class="col-md-4">
                    <label for="connection_type" class="form-label">Tipo de ligação</label>
                    <select id="connection_type" name="connection_type" class="form-select @error('connection_type') is-invalid @enderror">
                        @foreach ($types as $t)
                            <option value="{{ $t }}" @selected(old('connection_type', $connection->connection_type) === $t)>{{ $t }}</option>
                        @endforeach
                    </select>
                    @error('connection_type') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-md-4">
                    <label for="installation_date" class="form-label">Data de instalação</label>
                    <input id="installation_date" type="date" name="installation_date" max="{{ now()->toDateString() }}"
                           value="{{ old('installation_date', $connection->installation_date?->toDateString()) }}"
                           class="form-control @error('installation_date') is-invalid @enderror">
                    @error('installation_date') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-md-4">
                    <label for="status" class="form-label">Estado</label>
                    <select id="status" name="status" class="form-select @error('status') is-invalid @enderror">
                        @foreach ($statuses as $k => $l)
                            <option value="{{ $k }}" @selected(old('status', $connection->status ?: 'activa') === $k)>{{ $l }}</option>
                        @endforeach
                    </select>
                    @error('status') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-md-4">
                    <label for="neighborhood" class="form-label">Bairro</label>
                    <input id="neighborhood" name="neighborhood" value="{{ old('neighborhood', $connection->neighborhood) }}" class="form-control @error('neighborhood') is-invalid @enderror" required>
                    @error('neighborhood') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-md-8">
                    <label for="address" class="form-label">Endereço da ligação</label>
                    <input id="address" name="address" value="{{ old('address', $connection->address) }}" class="form-control @error('address') is-invalid @enderror" required>
                    @error('address') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-md-6">
                    <label for="latitude" class="form-label">Latitude <span class="text-muted fw-normal">(opcional)</span></label>
                    <input id="latitude" name="latitude" inputmode="decimal" value="{{ old('latitude', $connection->latitude) }}" class="form-control @error('latitude') is-invalid @enderror">
                    @error('latitude') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-md-6">
                    <label for="longitude" class="form-label">Longitude <span class="text-muted fw-normal">(opcional)</span></label>
                    <input id="longitude" name="longitude" inputmode="decimal" value="{{ old('longitude', $connection->longitude) }}" class="form-control @error('longitude') is-invalid @enderror">
                    @error('longitude') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
            </div>
        </div>
    </div>

    <div class="d-flex gap-2">
        <button type="submit" class="btn btn-primary">{{ $editing ? 'Guardar alterações' : 'Criar ligação' }}</button>
        <a href="{{ $editing ? route('connections.show', $connection) : route('connections.index') }}" class="btn btn-outline-secondary">Cancelar</a>
    </div>
</form>
@endsection
