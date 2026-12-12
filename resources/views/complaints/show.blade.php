@extends('layouts.app')

@section('title', 'Reclamação ' . $item->protocol)

@section('content')
<div class="sg-pagehead">
    <div>
        <h1>{{ $item->protocol }}</h1>
        <p>{!! \App\Support\Ui::pill('complaint', $item->status) !!} · {{ \App\Models\Complaint::TYPES[$item->type] ?? $item->type }}</p>
    </div>
    <a href="{{ route('complaints.index') }}" class="btn btn-outline-secondary">Voltar</a>
</div>

<div class="row g-3">
    <div class="col-lg-7">
        <div class="card mb-3">
            <div class="card-header">Reclamação</div>
            <div class="card-body p-4">
                <p style="white-space: pre-line">{{ $item->description }}</p>
                <div class="row g-3 small">
                    <div class="col-sm-6"><div class="text-muted">Consumidor</div><a href="{{ route('customers.show', $item->customer) }}" class="text-decoration-none fw-semibold">{{ $item->customer?->full_name }}</a> <span class="text-muted">{{ $item->customer?->customer_code }}</span></div>
                    <div class="col-sm-6"><div class="text-muted">Ligação</div>@if ($item->connection)<a href="{{ route('connections.show', $item->connection) }}" class="text-decoration-none">{{ $item->connection->connection_code }}</a>@else — @endif</div>
                    <div class="col-sm-6"><div class="text-muted">Registada</div>{{ \App\Support\Ui::date($item->created_at, 'd/m/Y H:i') }} · {{ $item->source === 'portal' ? 'pelo portal' : ($item->creator?->name ?? '—') }}</div>
                    <div class="col-sm-6"><div class="text-muted">Encerramento</div>{{ \App\Support\Ui::date($item->closed_at, 'd/m/Y H:i') }}</div>
                    @if ($item->attachment_path) <div class="col-12"><a href="{{ route('complaints.attachment', $item) }}" target="_blank" class="btn btn-sm btn-outline-secondary"><i class="bi bi-paperclip me-1"></i>Ver anexo</a></div> @endif
                </div>
            </div>
        </div>

        @if ($item->resolution)
            <div class="card">
                <div class="card-header">Resolução</div>
                <div class="card-body p-4" style="white-space: pre-line">{{ $item->resolution }}</div>
            </div>
        @endif
    </div>

    <div class="col-lg-5">
        @can('complaints.edit')
            <div class="card">
                <div class="card-header">Tratar reclamação</div>
                <div class="card-body p-4">
                    <form method="POST" action="{{ route('complaints.update', $item) }}">
                        @csrf @method('PUT')
                        <label for="status" class="form-label">Estado</label>
                        <select id="status" name="status" class="form-select mb-3">
                            @foreach ($statuses as $k => $l) <option value="{{ $k }}" @selected(old('status', $item->status) === $k)>{{ $l }}</option> @endforeach
                        </select>
                        <label for="assigned_to" class="form-label">Responsável</label>
                        <select id="assigned_to" name="assigned_to" class="form-select mb-3">
                            <option value="">Sem responsável</option>
                            @foreach ($staff as $u) <option value="{{ $u->id }}" @selected((string) old('assigned_to', $item->assigned_to) === (string) $u->id)>{{ $u->name }}</option> @endforeach
                        </select>
                        <label for="resolution" class="form-label">Resolução</label>
                        <textarea id="resolution" name="resolution" rows="4" class="form-control mb-1" placeholder="Obrigatória para resolver, rejeitar ou encerrar">{{ old('resolution', $item->resolution) }}</textarea>
                        <div class="form-text mb-3">O consumidor é avisado no portal quando o estado muda.</div>
                        <button class="btn btn-primary" type="submit">Guardar</button>
                    </form>
                </div>
            </div>
        @endcan
    </div>
</div>
@endsection
