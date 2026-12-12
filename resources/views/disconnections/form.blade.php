@extends('layouts.app')

@section('title', 'Nova ordem de corte')

@section('content')
<div class="sg-pagehead">
    <div>
        <h1>Nova ordem de corte</h1>
        <p>A ligação só passa a "cortada" quando o corte for executado no terreno.</p>
    </div>
    <a href="{{ route('disconnections.index') }}" class="btn btn-outline-secondary">Voltar</a>
</div>

<form method="POST" action="{{ route('disconnections.store') }}" novalidate>
    @csrf
    <div class="card mb-3" style="max-width: 900px;">
        <div class="card-header">Ligação</div>
        <div class="card-body p-4">
            @include('partials.lookup', [
                'name'        => 'connection_id',
                'url'         => route('connections.lookup'),
                'selected'    => $selected,
                'placeholder' => 'Pesquise por código da ligação, endereço ou consumidor',
                'invalid'     => $errors->has('connection_id'),
            ])
            @error('connection_id') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
        </div>
    </div>

    <div class="card mb-3" style="max-width: 900px;">
        <div class="card-header">Motivo</div>
        <div class="card-body p-4">
            <div class="row g-3">
                <x-select name="reason_type" label="Tipo de motivo" :options="$reasons" value="falta_pagamento" col="col-md-6" />
                <x-field name="reason" label="Descrição do motivo" col="col-md-6" />
                <x-field name="notes" label="Observações (opcional)" col="col-12" />
            </div>
        </div>
    </div>

    <div class="d-flex gap-2">
        <button type="submit" class="btn btn-danger">Registar ordem de corte</button>
        <a href="{{ route('disconnections.index') }}" class="btn btn-outline-secondary">Cancelar</a>
    </div>
</form>
@endsection
