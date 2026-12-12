@extends('layouts.app')

@section('title', 'Notificações')

@section('content')
<div class="sg-pagehead">
    <div>
        <h1>Notificações</h1>
        <p>Avisos sobre facturas, pagamentos e a sua ligação.</p>
    </div>
    <form method="POST" action="{{ route('portal.notifications.read') }}">
        @csrf
        <button class="btn btn-outline-primary" type="submit">Marcar todas como lidas</button>
    </form>
</div>

<div class="card" style="max-width: 900px;">
    @forelse ($items as $n)
        <div class="px-4 py-3 {{ ! $loop->last ? 'border-bottom' : '' }} {{ $n->read_at ? '' : 'bg-light' }}">
            <div class="d-flex justify-content-between gap-3">
                <div>
                    <div class="fw-semibold">@if (! $n->read_at)<span class="sg-pill ok me-1">Nova</span>@endif{{ $n->title }}</div>
                    <div class="small text-muted">{{ $n->message }}</div>
                </div>
                <div class="small text-muted text-nowrap">{{ \App\Support\Ui::date($n->created_at, 'd/m/Y H:i') }}</div>
            </div>
        </div>
    @empty
        <div class="sg-empty">Não tem notificações.</div>
    @endforelse
</div>
<div class="mt-3">{{ $items->links() }}</div>
@endsection
