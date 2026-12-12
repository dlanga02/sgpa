@extends('layouts.app')

@section('title', 'Reclamações')

@section('content')
<div class="sg-pagehead">
    <div>
        <h1>Reclamações</h1>
        <p>Registe um problema e acompanhe a resposta.</p>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-5">
        <div class="card">
            <div class="card-header">Nova reclamação</div>
            <div class="card-body p-4">
                <form method="POST" action="{{ route('portal.complaints.store') }}" enctype="multipart/form-data" novalidate>
                    @csrf
                    <div class="mb-3">
                        <label for="type" class="form-label">Assunto</label>
                        <select id="type" name="type" class="form-select @error('type') is-invalid @enderror">
                            @foreach ($types as $k => $l) <option value="{{ $k }}" @selected(old('type', 'outro') === $k)>{{ $l }}</option> @endforeach
                        </select>
                        @error('type') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    @if ($connections->count())
                        <div class="mb-3">
                            <label for="connection_id" class="form-label">Ligação <span class="text-muted fw-normal">(opcional)</span></label>
                            <select id="connection_id" name="connection_id" class="form-select @error('connection_id') is-invalid @enderror">
                                <option value="">Nenhuma em especial</option>
                                @foreach ($connections as $c) <option value="{{ $c->id }}" @selected((string) old('connection_id') === (string) $c->id)>{{ $c->connection_code }} · {{ $c->address }}</option> @endforeach
                            </select>
                            @error('connection_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                    @endif
                    <div class="mb-3">
                        <label for="description" class="form-label">Descrição</label>
                        <textarea id="description" name="description" rows="5" class="form-control @error('description') is-invalid @enderror">{{ old('description') }}</textarea>
                        @error('description') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="mb-3">
                        <label for="attachment" class="form-label">Anexo <span class="text-muted fw-normal">(imagem ou PDF, opcional)</span></label>
                        <input id="attachment" type="file" name="attachment" accept="image/*,.pdf" class="form-control @error('attachment') is-invalid @enderror">
                        @error('attachment') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <button class="btn btn-primary" type="submit">Enviar reclamação</button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="card">
            <div class="card-header">As minhas reclamações</div>
            @forelse ($items as $c)
                <div class="px-4 py-3 {{ ! $loop->last ? 'border-bottom' : '' }}">
                    <div class="d-flex justify-content-between align-items-start gap-2">
                        <div>
                            <span class="fw-semibold">{{ $c->protocol }}</span>
                            <span class="text-muted small ms-1">{{ \App\Models\Complaint::TYPES[$c->type] ?? $c->type }} · {{ \App\Support\Ui::date($c->created_at) }}</span>
                        </div>
                        {!! \App\Support\Ui::pill('complaint', $c->status) !!}
                    </div>
                    <div class="small mt-1">{{ \Illuminate\Support\Str::limit($c->description, 160) }}</div>
                    @if ($c->resolution)
                        <div class="small mt-2 p-2 bg-light rounded"><strong>Resposta:</strong> {{ $c->resolution }}</div>
                    @endif
                </div>
            @empty
                <div class="sg-empty">Ainda não fez nenhuma reclamação.</div>
            @endforelse
        </div>
        <div class="mt-3">{{ $items->links() }}</div>
    </div>
</div>
@endsection
