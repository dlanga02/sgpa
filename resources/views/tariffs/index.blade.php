@extends('layouts.app')

@section('title', 'Tarifas')

@section('content')
<div class="sg-pagehead">
    <div>
        <h1>Tarifas</h1>
        <p>Preços por tipo de ligação. A tarifa em vigor na data da leitura é a que se aplica à factura.</p>
    </div>
    @can('tariffs.create')
        <a href="{{ route('tariffs.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i>Nova tarifa</a>
    @endcan
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table">
            <thead><tr><th>Tarifa</th><th>Tipo</th><th>Modalidade</th><th class="num">Tarifa fixa</th><th>Vigência</th><th>Estado</th><th class="text-end">Acções</th></tr></thead>
            <tbody>
            @forelse ($tariffs as $t)
                <tr>
                    <td><a href="{{ route('tariffs.show', $t) }}" class="fw-semibold text-decoration-none">{{ $t->name }}</a>
                        <div class="text-muted small">{{ $t->rules_count }} {{ $t->rules_count === 1 ? 'escalão' : 'escalões' }}</div></td>
                    <td>{{ $t->tariff_type }}</td>
                    <td>{{ $t->mode === 'unica' ? 'Preço único' : 'Progressiva' }}</td>
                    <td class="num">{{ \App\Support\Ui::mt($t->fixed_fee) }}</td>
                    <td class="text-nowrap">{{ \App\Support\Ui::date($t->effective_date) }} — {{ $t->expiry_date ? \App\Support\Ui::date($t->expiry_date) : 'sem fim' }}</td>
                    <td>{!! \App\Support\Ui::pill('tariff', $t->status) !!}</td>
                    <td class="text-end text-nowrap">
                        <a href="{{ route('tariffs.show', $t) }}" class="btn btn-sm btn-outline-secondary">Ver</a>
                        @can('tariffs.edit') <a href="{{ route('tariffs.edit', $t) }}" class="btn btn-sm btn-outline-primary">Editar</a> @endcan
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="sg-empty">Ainda não há tarifas. Sem tarifa não é possível emitir facturas.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
