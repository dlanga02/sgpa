@extends('layouts.app')

@section('title', 'Contador ' . $meter->meter_number)

@php
    $pill   = ['activo' => 'ok', 'avariado' => 'bad', 'em_stock' => 'warn', 'retirado' => 'off'];
    $field  = fn ($label, $value) => '<div class="col-sm-6"><div class="text-muted small">' . e($label) . '</div><div>' . ($value !== null && $value !== '' ? e($value) : '—') . '</div></div>';
    $installed = in_array($meter->status, ['activo', 'avariado'], true);
@endphp

@section('content')
<div class="sg-pagehead">
    <div>
        <h1>Contador {{ $meter->meter_number }}</h1>
        <p><span class="sg-pill {{ $pill[$meter->status] ?? 'off' }}">{{ $statuses[$meter->status] ?? ucfirst($meter->status) }}</span></p>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('meters.index') }}" class="btn btn-outline-secondary">Voltar</a>
        @can('meters.edit')
            <a href="{{ route('meters.edit', $meter) }}" class="btn btn-primary">Editar</a>
        @endcan
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-7">
        <div class="card">
            <div class="card-header">Dados do contador</div>
            <div class="card-body p-4">
                <div class="row g-3">
                    {!! $field('Número', $meter->meter_number) !!}
                    {!! $field('Número de série', $meter->serial_number) !!}
                    {!! $field('Marca', $meter->brand) !!}
                    {!! $field('Modelo', $meter->model) !!}
                    {!! $field('Instalado em', $meter->installation_date?->format('d/m/Y')) !!}
                    {!! $field('Retirado em', $meter->removal_date?->format('d/m/Y')) !!}
                    {!! $field('Leitura inicial', number_format((float) $meter->initial_reading, 3, ',', ' ') . ' m³') !!}
                    <div class="col-sm-6">
                        <div class="text-muted small">Ligação</div>
                        @if ($meter->connection)
                            <a href="{{ route('connections.show', $meter->connection) }}" class="text-decoration-none fw-semibold">{{ $meter->connection->connection_code }}</a>
                            <div class="text-muted small">{{ $meter->connection->customer?->full_name }}</div>
                        @else — @endif
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        @can('meters.edit')
            @if ($installed)
                <div class="card mb-3">
                    <div class="card-header">Avaria</div>
                    <div class="card-body p-4">
                        <p class="text-muted small">{{ $meter->status === 'avariado' ? 'O contador está marcado como avariado.' : 'Marque o contador como avariado se deixar de medir correctamente.' }}</p>
                        <form method="POST" action="{{ route('meters.fault', $meter) }}">
                            @csrf @method('PATCH')
                            <button class="btn btn-sm {{ $meter->status === 'avariado' ? 'btn-outline-primary' : 'btn-outline-danger' }}" type="submit">
                                {{ $meter->status === 'avariado' ? 'Marcar como activo' : 'Marcar como avariado' }}
                            </button>
                        </form>
                    </div>
                </div>
            @endif

            @if ($meter->status !== 'retirado')
                <div class="card">
                    <div class="card-header">Retirar contador</div>
                    <div class="card-body p-4">
                        <p class="text-muted small">O contador deixa de estar activo, mas o registo fica no histórico da ligação.</p>
                        <form method="POST" action="{{ route('meters.retire', $meter) }}" onsubmit="return confirm('Retirar o contador {{ e($meter->meter_number) }}?')">
                            @csrf
                            <label for="removal_date" class="form-label">Data de retirada</label>
                            <input id="removal_date" type="date" name="removal_date" max="{{ now()->toDateString() }}" value="{{ old('removal_date', now()->toDateString()) }}" class="form-control mb-1 @error('removal_date') is-invalid @enderror">
                            @error('removal_date') <div class="invalid-feedback d-block mb-2">{{ $message }}</div> @enderror
                            <button class="btn btn-outline-danger btn-sm mt-2" type="submit">Retirar contador</button>
                        </form>
                    </div>
                </div>
            @endif
        @endcan
    </div>
</div>
@endsection
