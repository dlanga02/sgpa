@extends('layouts.app')

@section('title', 'Caixa')

@section('content')
<div class="sg-pagehead">
    <div>
        <h1>Caixa</h1>
        <p>Abra a caixa no início do turno e feche-a no fim, contando o dinheiro.</p>
    </div>
</div>

@if ($current)
    <div class="card mb-4" style="max-width: 760px;">
        <div class="card-body p-4 d-flex justify-content-between align-items-center flex-wrap gap-3">
            <div>
                <div class="fw-semibold">Tem uma caixa aberta</div>
                <div class="text-muted small">Aberta em {{ \App\Support\Ui::date($current->opened_at, 'd/m/Y H:i') }} · saldo inicial {{ \App\Support\Ui::mt($current->opening_balance) }}</div>
            </div>
            <a href="{{ route('cash.show', $current) }}" class="btn btn-primary">Ver e fechar caixa</a>
        </div>
    </div>
@else
    <div class="card mb-4" style="max-width: 760px;">
        <div class="card-header">Abrir caixa</div>
        <div class="card-body p-4">
            <form method="POST" action="{{ route('cash.open') }}" class="row g-2 align-items-end">
                @csrf
                <div class="col-sm-6">
                    <label for="opening_balance" class="form-label">Saldo inicial em dinheiro (MT)</label>
                    <input id="opening_balance" name="opening_balance" type="number" step="0.01" min="0" value="{{ old('opening_balance', '0') }}" class="form-control @error('opening_balance') is-invalid @enderror">
                    @error('opening_balance') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-sm-4 d-grid"><button class="btn btn-primary" type="submit">Abrir caixa</button></div>
            </form>
        </div>
    </div>
@endif

<div class="card">
    <div class="card-header">Histórico de caixas</div>
    <div class="table-responsive">
        <table class="table">
            <thead><tr><th>N.º</th><th>Operador</th><th>Abertura</th><th>Fecho</th><th class="num">Recebido</th><th class="num">Diferença</th><th>Estado</th><th class="text-end"></th></tr></thead>
            <tbody>
            @forelse ($sessions as $s)
                <tr>
                    <td class="fw-semibold">{{ $s->id }}</td>
                    <td>{{ $s->user?->name }}</td>
                    <td class="text-nowrap">{{ \App\Support\Ui::date($s->opened_at, 'd/m/Y H:i') }}</td>
                    <td class="text-nowrap">{{ \App\Support\Ui::date($s->closed_at, 'd/m/Y H:i') }}</td>
                    <td class="num">{{ $s->status === 'fechada' ? \App\Support\Ui::mt($s->total_collected) : '—' }}</td>
                    <td class="num {{ $s->difference !== null && abs($s->difference) > 0.004 ? 'text-danger fw-semibold' : '' }}">{{ $s->status === 'fechada' ? \App\Support\Ui::mt($s->difference) : '—' }}</td>
                    <td>{!! \App\Support\Ui::pill('cash', $s->status) !!}</td>
                    <td class="text-end"><a href="{{ route('cash.show', $s) }}" class="btn btn-sm btn-outline-secondary">Ver</a></td>
                </tr>
            @empty
                <tr><td colspan="8" class="sg-empty">Ainda não há caixas.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-3">{{ $sessions->links() }}</div>
@endsection
