@extends('layouts.app')

@section('title', 'Enviar comprovativo')

@php
    $label = ['recebido' => 'Em validação', 'lido' => 'Em validação', 'falhou' => 'Em validação', 'aprovado' => 'Aprovado', 'rejeitado' => 'Não aceite'];
    $pill  = ['recebido' => 'warn', 'lido' => 'warn', 'falhou' => 'warn', 'aprovado' => 'ok', 'rejeitado' => 'bad'];
@endphp

@section('content')
<div class="sg-pagehead">
    <div>
        <h1>Enviar comprovativo</h1>
        <p>Pagou por transferência, M-Pesa ou e-Mola? Envie aqui o comprovativo. A entidade valida e regista o pagamento.</p>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-5">
        <div class="card">
            <div class="card-header">Novo comprovativo</div>
            <div class="card-body p-4">
                <form method="POST" action="{{ route('portal.proofs.store') }}" enctype="multipart/form-data" novalidate x-data="{ busy: false }" @submit="busy = true">
                    @csrf
                    <div class="mb-3">
                        <label for="file" class="form-label">Foto ou PDF do comprovativo</label>
                        <input id="file" type="file" name="file" accept="image/*,.pdf" class="form-control @error('file') is-invalid @enderror">
                        <div class="form-text">JPG, PNG, WEBP ou PDF, até 3 MB.</div>
                        @error('file') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="text-center text-muted small mb-2">ou</div>
                    <div class="mb-3">
                        <label for="text" class="form-label">Texto do SMS</label>
                        <textarea id="text" name="text" rows="4" class="form-control @error('text') is-invalid @enderror" placeholder="Cole aqui a mensagem que recebeu">{{ old('text') }}</textarea>
                        @error('text') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="mb-3">
                        <label for="note" class="form-label">N.º da factura <span class="text-muted fw-normal">(opcional)</span></label>
                        <input id="note" name="note" value="{{ old('note') }}" class="form-control @error('note') is-invalid @enderror" placeholder="FT-2026-000005">
                        @error('note') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <button class="btn btn-primary" type="submit" :disabled="busy"><span x-show="!busy">Enviar comprovativo</span><span x-show="busy" x-cloak>A enviar…</span></button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="card">
            <div class="card-header">Os meus comprovativos</div>
            @forelse ($items as $p)
                <div class="px-4 py-3 {{ ! $loop->last ? 'border-bottom' : '' }}">
                    <div class="d-flex justify-content-between align-items-start gap-2">
                        <div>
                            <span class="fw-semibold">Comprovativo n.º {{ $p->id }}</span>
                            <div class="text-muted small">Enviado em {{ \App\Support\Ui::date($p->created_at, 'd/m/Y H:i') }}</div>
                        </div>
                        <span class="sg-pill {{ $pill[$p->status] ?? 'off' }}">{{ $label[$p->status] ?? $p->status }}</span>
                    </div>
                    @if ($p->status === 'rejeitado' && $p->reject_reason)
                        <div class="small mt-2 p-2 bg-light rounded"><strong>Motivo:</strong> {{ $p->reject_reason }}</div>
                    @endif
                    @if ($p->status === 'aprovado')
                        <div class="small mt-1 text-success">Pagamento registado. Veja o recibo em Pagamentos.</div>
                    @endif
                </div>
            @empty
                <div class="sg-empty">Ainda não enviou nenhum comprovativo.</div>
            @endforelse
        </div>
        <div class="mt-3">{{ $items->links() }}</div>
    </div>
</div>
@endsection
