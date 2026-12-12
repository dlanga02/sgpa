@extends('layouts.app')

@section('title', 'Facturação em lote')

@section('content')
<div class="sg-pagehead">
    <div>
        <h1>Facturação em lote</h1>
        <p>Emite de uma só vez as facturas de todas as leituras válidas de um período.</p>
    </div>
    <a href="{{ route('invoices.index') }}" class="btn btn-outline-secondary">Voltar</a>
</div>

<div class="card mb-3" style="max-width: 760px;">
    <div class="card-body p-4">
        <form method="GET" class="row g-2 align-items-end mb-4">
            <div class="col-sm-6">
                <label for="period" class="form-label">Período de facturação</label>
                <input id="period" type="month" name="period" value="{{ $period }}" class="form-control">
            </div>
            <div class="col-sm-3 d-grid"><button class="btn btn-outline-primary" type="submit">Ver</button></div>
        </form>

        <p class="mb-1"><strong>{{ $count }}</strong> {{ $count === 1 ? 'leitura pronta' : 'leituras prontas' }} para facturar em {{ $period }}.</p>

        @if ($count > 0)
            <ul class="small text-muted ps-3">
                @foreach ($sample as $r)
                    <li>{{ $r->connection?->connection_code }} · {{ $r->connection?->customer?->full_name }} · {{ \App\Support\Ui::m3($r->consumption) }}</li>
                @endforeach
                @if ($count > $sample->count()) <li>e mais {{ $count - $sample->count() }}…</li> @endif
            </ul>

            <form method="POST" action="{{ route('invoices.batch.run') }}" onsubmit="return confirm('Emitir {{ $count }} facturas para {{ $period }}?')">
                @csrf
                <input type="hidden" name="period" value="{{ $period }}">
                <button class="btn btn-primary" type="submit">Emitir {{ $count }} {{ $count === 1 ? 'factura' : 'facturas' }}</button>
            </form>
        @else
            <p class="text-muted small mb-0">Não há leituras por facturar neste período. Verifique as <a href="{{ route('readings.pending', ['period' => $period]) }}">leituras pendentes</a>.</p>
        @endif
    </div>
</div>
@endsection
