@extends('layouts.app')

@section('title', 'Leitura ' . $reading->billing_period)

@section('content')
<div class="sg-pagehead">
    <div>
        <h1>Leitura de {{ $reading->billing_period }}</h1>
        <p>{{ $reading->connection?->connection_code }} · {{ $reading->connection?->customer?->full_name }}
            · {!! \App\Support\Ui::pill('reading', $reading->status) !!}
            @if ($reading->reading_type === 'estimada') <span class="sg-pill warn">Estimada</span> @endif</p>
    </div>
    <a href="{{ route('readings.index') }}" class="btn btn-outline-secondary">Voltar</a>
</div>

@if ($reading->is_abnormal)
    <div class="alert alert-warning"><i class="bi bi-exclamation-triangle-fill me-2"></i><strong>Leitura anormal.</strong> {{ $reading->abnormal_reason }}</div>
@endif

<div class="row g-3">
    <div class="col-lg-7">
        <div class="card">
            <div class="card-header">Dados da leitura</div>
            <div class="card-body p-4">
                <div class="row g-3">
                    <div class="col-sm-4"><div class="text-muted small">Leitura anterior</div><div>{{ \App\Support\Ui::m3($reading->previous_reading) }}</div></div>
                    <div class="col-sm-4"><div class="text-muted small">Leitura actual</div><div>{{ \App\Support\Ui::m3($reading->current_reading) }}</div></div>
                    <div class="col-sm-4"><div class="text-muted small">Consumo</div><div class="fw-bold">{{ \App\Support\Ui::m3($reading->consumption) }}</div></div>
                    <div class="col-sm-4"><div class="text-muted small">Data da leitura</div><div>{{ \App\Support\Ui::date($reading->reading_date) }}</div></div>
                    <div class="col-sm-4"><div class="text-muted small">Contador</div><div>{{ $reading->meter?->meter_number }}</div></div>
                    <div class="col-sm-4"><div class="text-muted small">Leitor</div><div>{{ $reading->reader?->name ?? '—' }}</div></div>
                    @if ($reading->notes) <div class="col-12"><div class="text-muted small">Observações</div><div>{{ $reading->notes }}</div></div> @endif
                    @if ($reading->reset_reason) <div class="col-12"><div class="text-muted small">Excepção autorizada</div><div>{{ $reading->reset_reason }}</div></div> @endif
                    @if ($reading->photo_path)
                        <div class="col-12"><a href="{{ route('readings.photo', $reading) }}" target="_blank" class="btn btn-sm btn-outline-secondary"><i class="bi bi-image me-1"></i>Ver fotografia</a></div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        @if ($reading->status === 'valida')
            <div class="card mb-3">
                <div class="card-header">Facturação</div>
                <div class="card-body p-4">
                    @if ($invoice)
                        <p class="mb-2">Facturada em <a href="{{ route('invoices.show', $invoice) }}" class="fw-semibold text-decoration-none">{{ $invoice->invoice_number }}</a> · {{ \App\Support\Ui::mt($invoice->total_amount) }}</p>
                        {!! \App\Support\Ui::pill('invoice', $invoice->status) !!}
                    @else
                        @can('invoices.create')
                            <form method="POST" action="{{ route('invoices.fromReading', $reading) }}">
                                @csrf
                                <p class="text-muted small">Gera a factura com a tarifa em vigor. Os campos abaixo são opcionais.</p>
                                <div class="row g-2">
                                    <div class="col-5"><input name="discount" type="number" step="0.01" min="0" class="form-control form-control-sm" placeholder="Desconto (MT)" value="{{ old('discount') }}"></div>
                                    <div class="col-7"><input name="discount_reason" class="form-control form-control-sm" placeholder="Motivo do desconto" value="{{ old('discount_reason') }}"></div>
                                    <div class="col-5"><input name="extra_fee" type="number" step="0.01" min="0" class="form-control form-control-sm" placeholder="Taxa extra (MT)" value="{{ old('extra_fee') }}"></div>
                                    <div class="col-7"><input name="extra_fee_description" class="form-control form-control-sm" placeholder="Descrição da taxa" value="{{ old('extra_fee_description') }}"></div>
                                </div>
                                <button class="btn btn-primary btn-sm mt-3" type="submit">Gerar factura</button>
                            </form>
                        @else
                            <p class="text-muted small mb-0">Esta leitura ainda não foi facturada.</p>
                        @endcan
                    @endif
                </div>
            </div>
        @endif

        @if ($reading->status === 'anulada')
            <div class="card">
                <div class="card-header">Anulada</div>
                <div class="card-body p-4 small">
                    <div>{{ $reading->void_reason }}</div>
                    <div class="text-muted mt-1">{{ \App\Support\Ui::date($reading->voided_at, 'd/m/Y H:i') }}</div>
                </div>
            </div>
        @else
            @can('readings.edit')
                <div class="card">
                    <div class="card-header">Anular leitura</div>
                    <div class="card-body p-4">
                        @if ($invoiced)
                            <p class="text-muted small mb-0">Esta leitura já foi facturada. Para a anular, anule primeiro a factura.</p>
                        @else
                            <p class="text-muted small">A leitura anulada fica no histórico e pode ser registada de novo.</p>
                            <form method="POST" action="{{ route('readings.void', $reading) }}" onsubmit="return confirm('Anular esta leitura?')">
                                @csrf
                                <input name="void_reason" class="form-control mb-1 @error('void_reason') is-invalid @enderror" placeholder="Motivo da anulação" value="{{ old('void_reason') }}">
                                @error('void_reason') <div class="invalid-feedback d-block mb-1">{{ $message }}</div> @enderror
                                <button class="btn btn-outline-danger btn-sm mt-1" type="submit">Anular leitura</button>
                            </form>
                        @endif
                    </div>
                </div>
            @endcan
        @endif
    </div>
</div>
@endsection
