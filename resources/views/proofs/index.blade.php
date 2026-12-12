@extends('layouts.app')

@section('title', 'Comprovativos')

@php $pill = ['recebido' => 'warn', 'lido' => 'warn', 'falhou' => 'bad', 'aprovado' => 'ok', 'rejeitado' => 'off']; @endphp

@section('content')
<div class="sg-pagehead">
    <div>
        <h1>Comprovativos de pagamento</h1>
        <p>Transferências, M-Pesa, e-Mola e SMS. A IA lê, o sistema valida e uma pessoa aprova.</p>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('sms.index') }}" class="btn btn-outline-secondary"><i class="bi bi-chat-dots me-1"></i>SMS enviados</a>
        @can('proofs.create')
            <a href="{{ route('proofs.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i>Novo comprovativo</a>
        @endcan
    </div>
</div>

<div class="d-flex flex-wrap gap-2 mb-3">
    <a href="{{ route('proofs.index') }}" class="btn btn-sm {{ request('status') ? 'btn-outline-secondary' : 'btn-secondary' }}">Todos</a>
    @foreach (\App\Models\PaymentProof::STATUSES as $k => $l)
        <a href="{{ route('proofs.index', ['status' => $k]) }}" class="btn btn-sm {{ request('status') === $k ? 'btn-secondary' : 'btn-outline-secondary' }}">{{ $l }} <span class="badge text-bg-light">{{ $counts[$k] ?? 0 }}</span></a>
    @endforeach
</div>

<form method="GET" class="row g-2 mb-3">
    @if (request('status')) <input type="hidden" name="status" value="{{ request('status') }}"> @endif
    <div class="col-md-6"><input type="search" name="q" value="{{ request('q') }}" class="form-control" placeholder="Código da transacção ou consumidor"></div>
    <div class="col-6 col-md-3">
        <select name="source" class="form-select" aria-label="Origem">
            <option value="">Todas as origens</option>
            <option value="caixa" @selected(request('source') === 'caixa')>Balcão</option>
            <option value="portal" @selected(request('source') === 'portal')>Portal</option>
            <option value="sms_entidade" @selected(request('source') === 'sms_entidade')>SMS da entidade</option>
        </select>
    </div>
    <div class="col-6 col-md-3 d-grid"><button class="btn btn-outline-primary" type="submit">Filtrar</button></div>
</form>

<div class="card">
    <div class="table-responsive">
        <table class="table">
            <thead><tr><th>N.º</th><th>Recebido em</th><th>Consumidor</th><th>Código da transacção</th><th class="num">Valor</th><th>Origem</th><th>Estado</th><th></th></tr></thead>
            <tbody>
            @forelse ($proofs as $p)
                @php $who = $p->matchedCustomer ?? $p->customer; @endphp
                <tr>
                    <td class="fw-semibold">{{ $p->id }}</td>
                    <td class="text-nowrap">{{ \App\Support\Ui::date($p->created_at, 'd/m/Y H:i') }}</td>
                    <td>{{ $who?->full_name ?? '—' }}<div class="text-muted small">{{ $who?->customer_code }}</div></td>
                    <td>{{ $p->transaction_id ?: '—' }}</td>
                    <td class="num">{{ isset($p->data['amount']) ? \App\Support\Ui::mt($p->data['amount']) : '—' }}</td>
                    <td>{{ ['portal' => 'Portal', 'sms_entidade' => 'SMS da entidade'][$p->source] ?? 'Balcão' }}</td>
                    <td><span class="sg-pill {{ $pill[$p->status] ?? 'off' }}">{{ \App\Models\PaymentProof::STATUSES[$p->status] ?? $p->status }}</span>
                        @if ($p->hasBlocking() && $p->isOpen()) <span class="sg-pill bad" title="Há erros por corrigir">Erros</span> @endif</td>
                    <td class="text-end"><a href="{{ route('proofs.show', $p) }}" class="btn btn-sm btn-outline-secondary">{{ $p->isOpen() ? 'Rever' : 'Ver' }}</a></td>
                </tr>
            @empty
                <tr><td colspan="8" class="sg-empty">Ainda não há comprovativos.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-3">{{ $proofs->links() }}</div>
@endsection
