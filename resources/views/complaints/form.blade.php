@extends('layouts.app')

@section('title', 'Nova reclamação')

@section('content')
<div class="sg-pagehead">
    <div>
        <h1>Nova reclamação</h1>
        <p>O protocolo é gerado ao guardar e fica visível para o consumidor no portal.</p>
    </div>
    <a href="{{ route('complaints.index') }}" class="btn btn-outline-secondary">Voltar</a>
</div>

<form method="POST" action="{{ route('complaints.store') }}" enctype="multipart/form-data" novalidate>
    @csrf

    <div class="card mb-3" style="max-width: 900px;">
        <div class="card-header">Quem reclama</div>
        <div class="card-body p-4">
            <label class="form-label">Consumidor</label>
            @include('partials.lookup', [
                'name'        => 'customer_id',
                'url'         => route('customers.lookup'),
                'selected'    => $selected,
                'placeholder' => 'Pesquise por nome, código, NUIT ou telefone',
                'invalid'     => $errors->has('customer_id'),
            ])
            @error('customer_id') <div class="text-danger small mt-1">{{ $message }}</div> @enderror

            <label class="form-label mt-3">Ligação <span class="text-muted fw-normal">(opcional)</span></label>
            @include('partials.lookup', [
                'name'        => 'connection_id',
                'url'         => route('connections.lookup'),
                'selected'    => null,
                'placeholder' => 'Pesquise a ligação a que se refere',
                'invalid'     => $errors->has('connection_id'),
            ])
            @error('connection_id') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
        </div>
    </div>

    <div class="card mb-3" style="max-width: 900px;">
        <div class="card-header">Reclamação</div>
        <div class="card-body p-4">
            <div class="row g-3">
                <x-select name="type" label="Tipo" :options="$types" value="outro" col="col-md-6" />
                <div class="col-md-6">
                    <label for="attachment" class="form-label">Anexo <span class="text-muted fw-normal">(imagem ou PDF, opcional)</span></label>
                    <input id="attachment" type="file" name="attachment" accept="image/*,.pdf" class="form-control @error('attachment') is-invalid @enderror">
                    @error('attachment') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-12">
                    <label for="description" class="form-label">Descrição</label>
                    <textarea id="description" name="description" rows="5" class="form-control @error('description') is-invalid @enderror">{{ old('description') }}</textarea>
                    @error('description') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
            </div>
        </div>
    </div>

    <div class="d-flex gap-2">
        <button type="submit" class="btn btn-primary">Registar reclamação</button>
        <a href="{{ route('complaints.index') }}" class="btn btn-outline-secondary">Cancelar</a>
    </div>
</form>
@endsection
