@extends('layouts.app')

@section('title', 'Comprovativo n.º ' . $proof->id)

@php
    $open  = $proof->isOpen();
    $pill  = ['recebido' => 'warn', 'lido' => 'warn', 'falhou' => 'bad', 'aprovado' => 'ok', 'rejeitado' => 'off'];
    $color = ['erro' => 'danger', 'aviso' => 'warning', 'info' => 'info'];
    $icon  = ['erro' => 'bi-x-octagon-fill', 'aviso' => 'bi-exclamation-triangle-fill', 'info' => 'bi-info-circle-fill'];
    $paidAt = ! empty($d['paid_at']) ? \App\Support\ProofRules::parseDate($d['paid_at'])?->format('Y-m-d\TH:i') : null;
@endphp

@section('content')
<div class="sg-pagehead">
    <div>
        <h1>Comprovativo n.º {{ $proof->id }}</h1>
        <p><span class="sg-pill {{ $pill[$proof->status] ?? 'off' }}">{{ \App\Models\PaymentProof::STATUSES[$proof->status] ?? $proof->status }}</span>
            · {{ ['portal' => 'enviado pelo consumidor', 'sms_entidade' => 'SMS recebido no telemóvel da entidade'][$proof->source] ?? 'registado ao balcão' }}
            @if (($d['parsed_by'] ?? null) === 'regra') · lido por regra fixa, sem IA @endif
            · {{ \App\Support\Ui::date($proof->created_at, 'd/m/Y H:i') }}</p>
    </div>
    <a href="{{ route('proofs.index') }}" class="btn btn-outline-secondary">Voltar</a>
</div>

@if ($proof->status === 'aprovado' && $proof->payment)
    <div class="alert alert-success">Aprovado por {{ $proof->reviewer?->name }}. Pagamento <a href="{{ route('payments.show', $proof->payment) }}" class="alert-link">{{ $proof->payment->payment_number }}</a> registado.</div>
@elseif ($proof->status === 'rejeitado')
    <div class="alert alert-secondary">Rejeitado por {{ $proof->reviewer?->name }}. Motivo: {{ $proof->reject_reason }}</div>
@elseif ($proof->status === 'falhou')
    <div class="alert alert-warning d-flex justify-content-between align-items-center flex-wrap gap-2">
        <span>A leitura por IA falhou: {{ $proof->extraction_error }} Pode preencher os dados à mão ou tentar ler de novo.</span>
        @can('proofs.create')
            <form method="POST" action="{{ route('proofs.retry', $proof) }}">@csrf <button class="btn btn-sm btn-outline-dark" type="submit">Ler de novo</button></form>
        @endcan
    </div>
@endif

<div class="row g-3">
    <div class="col-lg-5">
        <div class="card mb-3">
            <div class="card-header">Original</div>
            <div class="card-body p-3">
                @if ($proof->input_type === 'image')
                    <a href="{{ route('proofs.file', $proof) }}" target="_blank"><img src="{{ route('proofs.file', $proof) }}" alt="Comprovativo" class="img-fluid rounded border"></a>
                @elseif ($proof->input_type === 'pdf')
                    <a href="{{ route('proofs.file', $proof) }}" target="_blank" class="btn btn-outline-secondary"><i class="bi bi-file-earmark-pdf me-1"></i>Abrir o PDF ({{ $proof->original_name }})</a>
                @else
                    <pre class="mb-0 small" style="white-space: pre-wrap;">{{ $proof->raw_text }}</pre>
                @endif
                @if ($proof->note) <div class="small text-muted mt-2">Nota do remetente: {{ $proof->note }}</div> @endif
            </div>
        </div>

        <div class="card">
            <div class="card-header">Verificações</div>
            <div class="card-body p-3">
                @forelse ($issues as $i)
                    <div class="alert alert-{{ $color[$i['level']] ?? 'secondary' }} py-2 small mb-2"><i class="bi {{ $icon[$i['level']] ?? 'bi-dot' }} me-1"></i>{{ $i['message'] }}</div>
                @empty
                    <div class="text-muted small">Sem verificações. Preencha os dados e clique em Guardar e validar.</div>
                @endforelse
            </div>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="card mb-3">
            <div class="card-header">Dados do pagamento @if ($open)<span class="text-muted fw-normal small ms-1">confira com o original e corrija o que for preciso</span>@endif</div>
            <div class="card-body p-4">
                @if ($open)
                    @can('proofs.approve')
                        <form method="POST" action="{{ route('proofs.update', $proof) }}" novalidate>
                            @csrf @method('PUT')
                            <div class="row g-3">
                                <div class="col-12">
                                    <label class="form-label">Consumidor</label>
                                    @include('partials.lookup', ['name' => 'customer_id', 'url' => route('customers.lookup'), 'selected' => $selected, 'placeholder' => 'Pesquise o consumidor', 'invalid' => $errors->has('customer_id')])
                                </div>
                                <div class="col-md-4">
                                    <label for="amount" class="form-label">Valor (MT)</label>
                                    <input id="amount" name="amount" type="number" step="0.01" min="0" value="{{ old('amount', $d['amount'] ?? '') }}" class="form-control @error('amount') is-invalid @enderror">
                                    @error('amount') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                                <div class="col-md-4">
                                    <label for="method" class="form-label">Método</label>
                                    <select id="method" name="method" class="form-select">
                                        @foreach ($methods as $m) <option value="{{ $m }}" @selected(old('method', $method) === $m)>{{ $m }}</option> @endforeach
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label for="paid_at" class="form-label">Data e hora</label>
                                    <input id="paid_at" name="paid_at" type="datetime-local" value="{{ old('paid_at', $paidAt) }}" class="form-control @error('paid_at') is-invalid @enderror">
                                    @error('paid_at') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                                <div class="col-md-6">
                                    <label for="transaction_id" class="form-label">Código da transacção</label>
                                    <input id="transaction_id" name="transaction_id" value="{{ old('transaction_id', $d['transaction_id'] ?? '') }}" class="form-control @error('transaction_id') is-invalid @enderror">
                                    @error('transaction_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                                <div class="col-md-6">
                                    <label for="invoice_reference" class="form-label">Factura</label>
                                    <input id="invoice_reference" name="invoice_reference" list="open-invoices" value="{{ old('invoice_reference', $d['invoice_reference'] ?? ($proof->matchedInvoice?->invoice_number ?? '')) }}" class="form-control" placeholder="FT-AAAA-NNNNNN (opcional)">
                                    <datalist id="open-invoices">
                                        @foreach ($open as $inv) <option value="{{ $inv->invoice_number }}">{{ \App\Support\Ui::mt($inv->balance) }} por pagar</option> @endforeach
                                    </datalist>
                                </div>
                                <div class="col-md-6">
                                    <label for="receiver_account" class="form-label">Destino (número ou conta)</label>
                                    <input id="receiver_account" name="receiver_account" value="{{ old('receiver_account', $d['receiver_account'] ?? $d['receiver_phone'] ?? '') }}" class="form-control">
                                    @if (! empty($d['receiver_name'])) <div class="form-text">Nome no documento: {{ $d['receiver_name'] }}</div> @endif
                                </div>
                                <div class="col-md-6">
                                    <label for="provider" class="form-label">Operador ou banco</label>
                                    <input id="provider" name="provider" value="{{ old('provider', $d['provider'] ?? '') }}" class="form-control">
                                    @if (! empty($d['sender_name']) || ! empty($d['sender_phone'])) <div class="form-text">Remetente: {{ $d['sender_name'] ?? '—' }} {{ $d['sender_phone'] ?? '' }}</div> @endif
                                </div>
                            </div>
                            <div class="d-flex flex-wrap gap-2 mt-4">
                                <button class="btn btn-outline-primary" type="submit" name="action" value="validate">Guardar e validar</button>
                                <button class="btn btn-primary" type="submit" name="action" value="approve" onclick="return confirm('Aprovar e registar o pagamento? Isto emite o recibo.')" @disabled($proof->hasBlocking())>Aprovar e registar pagamento</button>
                            </div>
                            @if ($proof->hasBlocking()) <div class="form-text mt-2">A aprovação fica bloqueada enquanto houver erros. Corrija os dados e valide de novo, ou rejeite.</div> @endif
                        </form>
                    @else
                        <p class="text-muted mb-0">Só quem tem permissão de aprovar comprovativos pode rever os dados.</p>
                    @endcan
                @else
                    <div class="row g-3 small">
                        <div class="col-sm-4"><div class="text-muted">Valor</div>{{ \App\Support\Ui::mt($d['amount'] ?? 0) }}</div>
                        <div class="col-sm-4"><div class="text-muted">Código</div>{{ $d['transaction_id'] ?? '—' }}</div>
                        <div class="col-sm-4"><div class="text-muted">Consumidor</div>{{ $proof->matchedCustomer?->full_name ?? '—' }}</div>
                    </div>
                @endif
            </div>
        </div>

        @can('proofs.approve')
            @if ($open)
                <div class="card">
                    <div class="card-header">Rejeitar</div>
                    <div class="card-body p-4">
                        <form method="POST" action="{{ route('proofs.reject', $proof) }}" onsubmit="return confirm('Rejeitar este comprovativo? O consumidor é avisado.')">
                            @csrf
                            <input name="reject_reason" class="form-control mb-1 @error('reject_reason') is-invalid @enderror" placeholder="Motivo (o consumidor vê-o)" value="{{ old('reject_reason') }}">
                            @error('reject_reason') <div class="invalid-feedback d-block mb-1">{{ $message }}</div> @enderror
                            <button class="btn btn-outline-danger btn-sm mt-1" type="submit">Rejeitar comprovativo</button>
                        </form>
                    </div>
                </div>
            @endif
        @endcan
    </div>
</div>
@endsection
