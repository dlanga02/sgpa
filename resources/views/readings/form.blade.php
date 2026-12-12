@extends('layouts.app')

@section('title', 'Registar leitura')

@section('content')
<div class="sg-pagehead">
    <div>
        <h1>Registar leitura</h1>
        <p>O consumo é calculado automaticamente a partir da leitura anterior.</p>
    </div>
    <a href="{{ route('readings.index') }}" class="btn btn-outline-secondary">Voltar</a>
</div>

<form method="POST" action="{{ route('readings.store') }}" enctype="multipart/form-data" novalidate
      x-data="readingForm(@js($selected), @js(route('readings.context')), {
          period: @js(old('billing_period', $period)),
          type: @js(old('reading_type', 'real')),
          current: @js(old('current_reading', '')),
          authorize: @js((bool) old('authorize_reset', false))
      })"
      @lookup-picked.window="if ($event.detail.name === 'connection_id') pick($event.detail.item)"
      @lookup-cleared.window="if ($event.detail.name === 'connection_id') reset()">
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

            <div class="mt-3" x-show="ctx" x-cloak>
                <template x-if="ctx && !ctx.ok"><div class="alert alert-warning mb-0" x-text="ctx.message"></div></template>
                <template x-if="ctx && ctx.ok">
                    <div class="row g-3">
                        <div class="col-sm-4"><div class="text-muted small">Contador</div><div class="fw-semibold" x-text="ctx.meter"></div></div>
                        <div class="col-sm-4"><div class="text-muted small">Leitura anterior (m³)</div><div class="fw-semibold" x-text="fmt(ctx.previous)"></div></div>
                        <div class="col-sm-4"><div class="text-muted small">Consumo médio (m³)</div><div class="fw-semibold" x-text="fmt(ctx.average)"></div></div>
                        <div class="col-12" x-show="ctx.duplicate"><div class="alert alert-danger mb-0">Já existe uma leitura válida deste contador para este período. Anule-a primeiro se precisar de a corrigir.</div></div>
                        <div class="col-12" x-show="ctx.faulty"><div class="alert alert-warning mb-0">Este contador está marcado como avariado. Considere uma leitura estimada.</div></div>
                    </div>
                </template>
            </div>
        </div>
    </div>

    <div class="card mb-3" style="max-width: 900px;">
        <div class="card-header">Leitura</div>
        <div class="card-body p-4">
            <div class="row g-3">
                <div class="col-md-4">
                    <label for="billing_period" class="form-label">Período de facturação</label>
                    <input id="billing_period" type="month" name="billing_period" x-model="period" @change="load()" class="form-control @error('billing_period') is-invalid @enderror">
                    @error('billing_period') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <x-field name="reading_date" label="Data da leitura" type="date" :value="now()->toDateString()" max="{{ now()->toDateString() }}" col="col-md-4" />
                <div class="col-md-4">
                    <label for="reading_type" class="form-label">Tipo de leitura</label>
                    <select id="reading_type" name="reading_type" x-model="type" class="form-select">
                        @foreach (\App\Models\MeterReading::TYPES as $k => $l) <option value="{{ $k }}">{{ $l }}</option> @endforeach
                    </select>
                </div>

                <div class="col-md-6" x-show="type === 'real'">
                    <label for="current_reading" class="form-label">Leitura actual (m³)</label>
                    <input id="current_reading" name="current_reading" type="number" step="0.001" min="0" x-model="current" class="form-control @error('current_reading') is-invalid @enderror">
                    @error('current_reading') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                    <div class="form-text" x-show="consumption !== null && !below()">Consumo: <strong x-text="fmt(consumption)"></strong> m³</div>
                </div>

                <div class="col-md-6" x-show="type === 'estimada'" x-cloak>
                    <label for="estimated_consumption" class="form-label">Consumo estimado (m³)</label>
                    <input id="estimated_consumption" name="estimated_consumption" type="number" step="0.001" min="0" value="{{ old('estimated_consumption') }}" class="form-control @error('estimated_consumption') is-invalid @enderror">
                    <div class="form-text">Deixe em branco para usar a média das últimas leituras.</div>
                    @error('estimated_consumption') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                </div>

                <div class="col-12" x-show="type === 'real' && below()" x-cloak>
                    <div class="alert alert-warning mb-0">
                        A leitura actual é inferior à anterior.
                        @can('readings.authorize')
                            Se o contador foi reiniciado ou substituído, autorize a excepção e indique o consumo apurado.
                            <div class="form-check mt-2">
                                <input class="form-check-input" type="checkbox" name="authorize_reset" value="1" id="authorize_reset" x-model="authorize">
                                <label class="form-check-label" for="authorize_reset">Autorizar leitura abaixo da anterior</label>
                            </div>
                            <div class="row g-2 mt-1" x-show="authorize">
                                <div class="col-md-8"><input name="reset_reason" value="{{ old('reset_reason') }}" class="form-control @error('reset_reason') is-invalid @enderror" placeholder="Motivo (por exemplo, contador reiniciado)"></div>
                                <div class="col-md-4"><input name="manual_consumption" type="number" step="0.001" min="0" value="{{ old('manual_consumption') }}" class="form-control" placeholder="Consumo apurado (m³)"></div>
                            </div>
                            @error('reset_reason') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                        @else
                            A leitura fica bloqueada. Peça a um responsável com autorização para registar esta excepção.
                        @endcan
                    </div>
                </div>

                <div class="col-md-6">
                    <label for="photo" class="form-label">Fotografia do contador <span class="text-muted fw-normal">(opcional)</span></label>
                    <input id="photo" type="file" name="photo" accept="image/*" capture="environment" class="form-control @error('photo') is-invalid @enderror">
                    @error('photo') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-md-6">
                    <label for="notes" class="form-label">Observações</label>
                    <input id="notes" name="notes" value="{{ old('notes') }}" class="form-control @error('notes') is-invalid @enderror">
                    @error('notes') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
            </div>
        </div>
    </div>

    <div class="d-flex gap-2">
        <button type="submit" class="btn btn-primary">Registar leitura</button>
        <a href="{{ route('readings.index') }}" class="btn btn-outline-secondary">Cancelar</a>
    </div>
</form>

<script>
    function readingForm(selected, url, init) {
        return {
            connection: selected ? selected.id : null,
            ctx: null, period: init.period, type: init.type, current: init.current, authorize: init.authorize,
            init() { if (this.connection) this.load(); },
            get consumption() {
                const c = parseFloat(this.current);
                return (isNaN(c) || !this.ctx || !this.ctx.ok) ? null : c - this.ctx.previous;
            },
            below() { return this.consumption !== null && this.consumption < 0; },
            fmt(v) { return Number(v).toLocaleString('pt-PT', { minimumFractionDigits: 3, maximumFractionDigits: 3 }); },
            pick(item) { this.connection = item.id; this.load(); },
            reset() { this.connection = null; this.ctx = null; },
            async load() {
                if (!this.connection) return;
                try {
                    const res = await fetch(url + '?connection=' + this.connection + '&period=' + encodeURIComponent(this.period), { headers: { 'Accept': 'application/json' } });
                    this.ctx = await res.json();
                } catch (e) { this.ctx = { ok: false, message: 'Não foi possível obter os dados do contador.' }; }
            }
        };
    }
</script>
@endsection
