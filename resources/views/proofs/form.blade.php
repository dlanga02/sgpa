@extends('layouts.app')

@section('title', 'Novo comprovativo')

@section('content')
<div class="sg-pagehead">
    <div>
        <h1>Novo comprovativo</h1>
        <p>Anexe a foto ou o PDF, ou cole o texto do SMS. Depois confira os dados lidos antes de aprovar.</p>
    </div>
    <a href="{{ route('proofs.index') }}" class="btn btn-outline-secondary">Voltar</a>
</div>

<form method="POST" action="{{ route('proofs.store') }}" enctype="multipart/form-data" novalidate x-data="{ busy: false }" @submit="busy = true">
    @csrf

    <div class="card mb-3" style="max-width: 900px;">
        <div class="card-header">Consumidor <span class="text-muted fw-normal small">(opcional, se o documento indicar a factura)</span></div>
        <div class="card-body p-4">
            @include('partials.lookup', [
                'name'        => 'customer_id',
                'url'         => route('customers.lookup'),
                'selected'    => $selected,
                'placeholder' => 'Pesquise por nome, código, NUIT ou telefone',
                'invalid'     => $errors->has('customer_id'),
            ])
        </div>
    </div>

    <div class="card mb-3" style="max-width: 900px;">
        <div class="card-header">Comprovativo</div>
        <div class="card-body p-4">
            <div class="mb-3">
                <label for="file" class="form-label">Foto ou PDF <span class="text-muted fw-normal">(JPG, PNG, WEBP ou PDF, até 3 MB)</span></label>
                <input id="file" type="file" name="file" accept="image/*,.pdf" class="form-control @error('file') is-invalid @enderror">
                @error('file') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
            <div class="text-center text-muted small my-2">ou</div>
            <div class="mb-3">
                <label for="text" class="form-label">Texto do SMS ou da mensagem</label>
                <textarea id="text" name="text" rows="5" class="form-control @error('text') is-invalid @enderror" placeholder="Cole aqui a mensagem tal como a recebeu">{{ old('text') }}</textarea>
                @error('text') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
            <div>
                <label for="note" class="form-label">Nota <span class="text-muted fw-normal">(opcional, por exemplo o n.º da factura)</span></label>
                <input id="note" name="note" value="{{ old('note') }}" class="form-control @error('note') is-invalid @enderror">
                @error('note') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
        </div>
    </div>

    <div class="d-flex gap-2 align-items-center">
        <button type="submit" class="btn btn-primary" :disabled="busy"><span x-show="!busy">Enviar e ler</span><span x-show="busy" x-cloak>A ler o documento…</span></button>
        <a href="{{ route('proofs.index') }}" class="btn btn-outline-secondary">Cancelar</a>
        <span class="small text-muted" x-show="busy" x-cloak>Pode demorar até 30 segundos.</span>
    </div>
</form>
@endsection
