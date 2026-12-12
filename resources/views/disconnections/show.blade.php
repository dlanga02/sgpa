@extends('layouts.app')

@section('title', 'Corte ' . $item->connection?->connection_code)

@section('content')
<div class="sg-pagehead">
    <div>
        <h1>Corte da ligação {{ $item->connection?->connection_code }}</h1>
        <p>{!! \App\Support\Ui::pill('disconnection', $item->status) !!}@if ($item->reconnection) <span class="sg-pill ok">Restabelecida</span>@endif · {{ $item->customer?->full_name }}</p>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('disconnections.index') }}" class="btn btn-outline-secondary">Voltar</a>
        @if ($item->status === 'executado' && ! $item->reconnection)
            @can('reconnections.create') <a href="{{ route('reconnections.create', ['disconnection' => $item->id]) }}" class="btn btn-primary">Restabelecer</a> @endcan
        @endif
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-7">
        <div class="card">
            <div class="card-header">Dados da ordem</div>
            <div class="card-body p-4">
                <div class="row g-3">
                    <div class="col-sm-6"><div class="text-muted small">Motivo</div><div>{{ \App\Models\Disconnection::REASONS[$item->reason_type] ?? $item->reason_type }}</div></div>
                    <div class="col-sm-6"><div class="text-muted small">Dívida vencida na ordem</div><div>{{ \App\Support\Ui::mt($item->debt_at_order) }}</div></div>
                    <div class="col-12"><div class="text-muted small">Descrição</div><div>{{ $item->reason }}</div></div>
                    <div class="col-sm-6"><div class="text-muted small">Ordenado por</div><div>{{ $item->orderer?->name ?? '—' }} em {{ \App\Support\Ui::date($item->created_at, 'd/m/Y H:i') }}</div></div>
                    <div class="col-sm-6"><div class="text-muted small">Ligação</div><a href="{{ route('connections.show', $item->connection) }}" class="text-decoration-none">{{ $item->connection?->connection_code }}</a> · {{ $item->connection?->address }}</div>
                    @if ($item->status === 'executado')
                        <div class="col-sm-6"><div class="text-muted small">Executado por</div><div>{{ $item->executor?->name ?? '—' }} em {{ \App\Support\Ui::date($item->executed_at, 'd/m/Y') }}</div></div>
                        <div class="col-sm-6"><div class="text-muted small">Taxa de corte</div><div>{{ \App\Support\Ui::mt($item->fee_amount) }}</div></div>
                        @if ($item->photo_path) <div class="col-12"><a href="{{ route('disconnections.photo', $item) }}" target="_blank" class="btn btn-sm btn-outline-secondary"><i class="bi bi-image me-1"></i>Ver fotografia</a></div> @endif
                    @endif
                    @if ($item->notes) <div class="col-12"><div class="text-muted small">Observações</div><div style="white-space: pre-line">{{ $item->notes }}</div></div> @endif
                    @if ($item->status === 'cancelado')
                        <div class="col-12"><div class="alert alert-secondary mb-0">Cancelada por {{ $item->canceller?->name }} em {{ \App\Support\Ui::date($item->cancelled_at, 'd/m/Y H:i') }}. Motivo: {{ $item->cancel_reason }}</div></div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        @can('disconnections.create')
            @if ($item->status === 'ordenado')
                <div class="card mb-3">
                    <div class="card-header">Executar corte</div>
                    <div class="card-body p-4">
                        <form method="POST" action="{{ route('disconnections.execute', $item) }}" enctype="multipart/form-data" onsubmit="return confirm('Confirma que o corte foi executado?')">
                            @csrf
                            <label for="executed_date" class="form-label">Data de execução</label>
                            <input id="executed_date" type="date" name="executed_date" max="{{ now()->toDateString() }}" value="{{ old('executed_date', now()->toDateString()) }}" class="form-control mb-2 @error('executed_date') is-invalid @enderror">
                            @error('executed_date') <div class="invalid-feedback d-block mb-1">{{ $message }}</div> @enderror
                            <label for="photo" class="form-label">Fotografia (opcional)</label>
                            <input id="photo" type="file" name="photo" accept="image/*" capture="environment" class="form-control mb-2 @error('photo') is-invalid @enderror">
                            @error('photo') <div class="invalid-feedback d-block mb-1">{{ $message }}</div> @enderror
                            <input name="notes" class="form-control mb-3" placeholder="Observações do fiscal" value="{{ old('notes') }}">
                            <button class="btn btn-danger" type="submit">Confirmar corte executado</button>
                        </form>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header">Cancelar ordem</div>
                    <div class="card-body p-4">
                        <form method="POST" action="{{ route('disconnections.cancel', $item) }}" onsubmit="return confirm('Cancelar esta ordem de corte?')">
                            @csrf
                            <input name="cancel_reason" class="form-control mb-1 @error('cancel_reason') is-invalid @enderror" placeholder="Motivo do cancelamento" value="{{ old('cancel_reason') }}">
                            @error('cancel_reason') <div class="invalid-feedback d-block mb-1">{{ $message }}</div> @enderror
                            <button class="btn btn-outline-secondary btn-sm mt-1" type="submit">Cancelar ordem</button>
                        </form>
                    </div>
                </div>
            @endif
        @endcan
    </div>
</div>
@endsection
