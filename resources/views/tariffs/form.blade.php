@extends('layouts.app')

@php $editing = $tariff->exists; @endphp

@section('title', $editing ? 'Editar tarifa' : 'Nova tarifa')

@section('content')
<div class="sg-pagehead">
    <div>
        <h1>{{ $editing ? 'Editar tarifa' : 'Nova tarifa' }}</h1>
        <p>As facturas já emitidas não mudam quando altera uma tarifa.</p>
    </div>
    <a href="{{ $editing ? route('tariffs.show', $tariff) : route('tariffs.index') }}" class="btn btn-outline-secondary">Voltar</a>
</div>

<form method="POST" action="{{ $editing ? route('tariffs.update', $tariff) : route('tariffs.store') }}" novalidate>
    @csrf
    @if ($editing) @method('PUT') @endif

    <div class="card mb-3" style="max-width: 900px;">
        <div class="card-header">Dados da tarifa</div>
        <div class="card-body p-4">
            <div class="row g-3">
                <x-field name="name" label="Nome" :value="$tariff->name" col="col-md-8" required autofocus />
                <x-select name="status" label="Estado" :options="$statuses" :value="$tariff->status" col="col-md-4" />
                <x-select name="tariff_type" label="Tipo de ligação" :options="$types" :value="$tariff->tariff_type" col="col-md-4" />
                <x-select name="mode" label="Modalidade" :options="$modes" :value="$tariff->mode" col="col-md-8" />
                <x-field name="fixed_fee" label="Tarifa fixa mensal (MT)" type="number" step="0.01" min="0" :value="$tariff->fixed_fee" col="col-md-4" />
                <x-field name="service_fee" label="Taxa de serviço (MT)" type="number" step="0.01" min="0" :value="$tariff->service_fee" col="col-md-4" />
                <x-field name="min_billable" label="Consumo mínimo facturado (m³)" type="number" step="0.001" min="0" :value="$tariff->min_billable ?? 0" col="col-md-4" hint="Quem consome menos paga como se tivesse consumido este valor. 0 = sem mínimo." />
                <x-field name="effective_date" label="Início de vigência" type="date" :value="$tariff->effective_date?->toDateString()" col="col-md-4" />
                <x-field name="expiry_date" label="Fim de vigência (opcional)" type="date" :value="$tariff->expiry_date?->toDateString()" col="col-md-4" />
            </div>
        </div>
    </div>

    <div class="card mb-3" style="max-width: 900px;" x-data="{ rows: @js($rows) }">
        <div class="card-header">Escalões de consumo</div>
        <div class="card-body p-4">
            <p class="text-muted small">Comece em 0 m³. O mínimo de cada escalão é o máximo do anterior, e o último pode ficar sem limite.</p>

            <div class="row g-2 text-muted small mb-1 d-none d-md-flex">
                <div class="col">De (m³)</div><div class="col">Até (m³)</div><div class="col">Preço por m³ (MT)</div><div class="col-auto" style="width: 90px;"></div>
            </div>

            <template x-for="(r, i) in rows" :key="i">
                <div class="row g-2 align-items-center mb-2">
                    <div class="col"><input type="number" step="0.001" min="0" class="form-control" :name="'rules[' + i + '][min]'" x-model="r.min" aria-label="De"></div>
                    <div class="col"><input type="number" step="0.001" min="0" class="form-control" :name="'rules[' + i + '][max]'" x-model="r.max" placeholder="sem limite" aria-label="Até"></div>
                    <div class="col"><input type="number" step="0.01" min="0" class="form-control" :name="'rules[' + i + '][price]'" x-model="r.price" aria-label="Preço"></div>
                    <div class="col-auto" style="width: 90px;"><button type="button" class="btn btn-sm btn-outline-danger" x-show="rows.length > 1" @click="rows.splice(i, 1)">Remover</button></div>
                </div>
            </template>

            <button type="button" class="btn btn-sm btn-outline-primary mt-1"
                    @click="rows.push({ min: rows.length ? (rows[rows.length - 1].max || '') : 0, max: '', price: '' })">Adicionar escalão</button>

            @error('rules') <div class="text-danger small mt-2">{{ $message }}</div> @enderror
            @foreach ($errors->get('rules.*') as $messages)
                @foreach ($messages as $m) <div class="text-danger small mt-1">{{ $m }}</div> @endforeach
            @endforeach
        </div>
    </div>

    <div class="d-flex gap-2">
        <button type="submit" class="btn btn-primary">{{ $editing ? 'Guardar tarifa' : 'Criar tarifa' }}</button>
        <a href="{{ $editing ? route('tariffs.show', $tariff) : route('tariffs.index') }}" class="btn btn-outline-secondary">Cancelar</a>
    </div>
</form>
@endsection
