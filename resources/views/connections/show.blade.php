@extends('layouts.app')

@section('title', 'Ligação ' . $connection->connection_code)

@php
    $pill      = ['activa' => 'ok', 'suspensa' => 'warn', 'cortada' => 'bad', 'inactiva' => 'off'];
    $meterPill = ['activo' => 'ok', 'avariado' => 'bad', 'em_stock' => 'warn', 'retirado' => 'off'];
    $meterLabel = \App\Models\Meter::STATUSES;
    $current   = $connection->activeMeter;
    $field     = fn ($label, $value) => '<div class="col-sm-6"><div class="text-muted small">' . e($label) . '</div><div>' . ($value !== null && $value !== '' ? e($value) : '—') . '</div></div>';
@endphp

@section('content')
<div class="sg-pagehead">
    <div>
        <h1>Ligação {{ $connection->connection_code }}</h1>
        <p>
            <span class="sg-pill {{ $pill[$connection->status] ?? 'off' }}">{{ $statuses[$connection->status] ?? ucfirst($connection->status) }}</span>
            · {{ $connection->connection_type }}
        </p>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('connections.index') }}" class="btn btn-outline-secondary">Voltar</a>
        @can('connections.edit')
            <a href="{{ route('connections.edit', $connection) }}" class="btn btn-primary">Editar</a>
        @endcan
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-7">
        <div class="card mb-3">
            <div class="card-header">Dados da ligação</div>
            <div class="card-body p-4">
                <div class="row g-3">
                    <div class="col-sm-6">
                        <div class="text-muted small">Consumidor</div>
                        @if ($connection->customer)
                            <a href="{{ route('customers.show', $connection->customer) }}" class="text-decoration-none fw-semibold">{{ $connection->customer->full_name }}</a>
                            <div class="text-muted small">{{ $connection->customer->customer_code }}</div>
                        @else — @endif
                    </div>
                    {!! $field('Data de instalação', $connection->installation_date?->format('d/m/Y')) !!}
                    {!! $field('Bairro', $connection->neighborhood) !!}
                    {!! $field('Endereço', $connection->address) !!}
                    {!! $field('Latitude', $connection->latitude) !!}
                    {!! $field('Longitude', $connection->longitude) !!}
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-header">Histórico de contadores</div>
            <div class="table-responsive">
                <table class="table">
                    <thead><tr><th>Contador</th><th>Instalado</th><th>Retirado</th><th>Estado</th></tr></thead>
                    <tbody>
                    @forelse ($connection->meters as $m)
                        <tr>
                            <td><a href="{{ route('meters.show', $m) }}" class="text-decoration-none fw-semibold">{{ $m->meter_number }}</a>
                                <div class="text-muted small">{{ trim(($m->brand ?? '') . ' ' . ($m->model ?? '')) ?: '—' }}</div></td>
                            <td>{{ $m->installation_date?->format('d/m/Y') ?? '—' }}</td>
                            <td>{{ $m->removal_date?->format('d/m/Y') ?? '—' }}</td>
                            <td><span class="sg-pill {{ $meterPill[$m->status] ?? 'off' }}">{{ $meterLabel[$m->status] ?? ucfirst($m->status) }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="sg-empty">Esta ligação ainda não teve contadores.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card">
            <div class="card-header">Contador instalado</div>
            <div class="card-body p-4">
                @if ($current)
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <a href="{{ route('meters.show', $current) }}" class="fs-5 fw-bold text-decoration-none">{{ $current->meter_number }}</a>
                            <div class="text-muted small">{{ trim(($current->brand ?? '') . ' ' . ($current->model ?? '')) ?: 'Sem marca ou modelo' }}</div>
                        </div>
                        <span class="sg-pill {{ $meterPill[$current->status] ?? 'off' }}">{{ $meterLabel[$current->status] ?? $current->status }}</span>
                    </div>
                    <div class="text-muted small mt-2">Instalado em {{ $current->installation_date?->format('d/m/Y') ?? '—' }} · leitura inicial {{ number_format((float) $current->initial_reading, 3, ',', ' ') }} m³</div>
                    @can('meters.create')
                        <a href="{{ route('meters.create', ['connection' => $connection->id]) }}" class="btn btn-outline-primary btn-sm mt-3">Substituir contador</a>
                    @endcan
                @else
                    <p class="text-muted mb-3">Esta ligação ainda não tem contador instalado.</p>
                    @can('meters.create')
                        <a href="{{ route('meters.create', ['connection' => $connection->id]) }}" class="btn btn-primary btn-sm">Instalar contador</a>
                    @endcan
                @endif
            </div>
        </div>
        <p class="text-muted small mt-3 mb-0">Registada em {{ $connection->created_at?->format('d/m/Y H:i') ?? '—' }}</p>
    </div>
</div>
@endsection
