@extends('layouts.app')

@section('title', 'Restabelecer ligação')

@section('content')
<div class="sg-pagehead">
    <div>
        <h1>Restabelecer ligação</h1>
        <p>Só se podem restabelecer ligações com corte já executado.@if ($fee > 0) Taxa de religação: {{ \App\Support\Ui::mt($fee) }}, que segue na próxima factura.@endif</p>
    </div>
    <a href="{{ route('reconnections.index') }}" class="btn btn-outline-secondary">Voltar</a>
</div>

@if ($options->isEmpty())
    <div class="card" style="max-width: 760px;"><div class="sg-empty">Não há ligações cortadas à espera de restabelecimento.</div></div>
@else
<form method="POST" action="{{ route('reconnections.store') }}" enctype="multipart/form-data" novalidate>
    @csrf
    <div class="card mb-3" style="max-width: 900px;">
        <div class="card-header">Ligação cortada</div>
        <div class="card-body p-4">
            <div class="row g-3">
                <div class="col-12">
                    <label for="disconnection_id" class="form-label">Ligação</label>
                    <select id="disconnection_id" name="disconnection_id" class="form-select @error('disconnection_id') is-invalid @enderror" onchange="window.location = '{{ route('reconnections.create') }}?disconnection=' + this.value">
                        <option value="">Escolha a ligação</option>
                        @foreach ($options as $id => $label) <option value="{{ $id }}" @selected((string) $chosen === (string) $id)>{{ $label }}</option> @endforeach
                    </select>
                    @error('disconnection_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>

                @if ($chosen)
                    <div class="col-12">
                        @if ($debt > 0)
                            <div class="alert alert-warning mb-0">
                                O consumidor tem <strong>{{ \App\Support\Ui::mt($debt) }}</strong> vencidos. Recomenda-se receber o pagamento antes de restabelecer.
                                Se mesmo assim autorizar, fica registado quem autorizou e porquê.
                                <div class="form-check mt-2">
                                    <input class="form-check-input" type="checkbox" name="authorize_with_debt" value="1" id="authorize_with_debt" @checked(old('authorize_with_debt'))>
                                    <label class="form-check-label" for="authorize_with_debt">Autorizo restabelecer com dívida pendente</label>
                                </div>
                                <input name="authorization_reason" class="form-control mt-2 @error('authorization_reason') is-invalid @enderror" placeholder="Motivo da autorização" value="{{ old('authorization_reason') }}">
                            </div>
                        @else
                            <div class="alert alert-success mb-0">O consumidor não tem facturas vencidas.</div>
                        @endif
                    </div>
                @endif

                <x-field name="executed_date" label="Data do restabelecimento" type="date" :value="now()->toDateString()" max="{{ now()->toDateString() }}" col="col-md-4" />
                <div class="col-md-8">
                    <label for="photo" class="form-label">Fotografia (opcional)</label>
                    <input id="photo" type="file" name="photo" accept="image/*" capture="environment" class="form-control @error('photo') is-invalid @enderror">
                    @error('photo') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <x-field name="notes" label="Observações (opcional)" col="col-12" />
            </div>
        </div>
    </div>

    <div class="d-flex gap-2">
        <button type="submit" class="btn btn-primary" @disabled(! $chosen)>Confirmar restabelecimento</button>
        <a href="{{ route('reconnections.index') }}" class="btn btn-outline-secondary">Cancelar</a>
    </div>
</form>
@endif
@endsection
