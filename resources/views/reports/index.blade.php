@extends('layouts.app')

@section('title', 'Relatórios')

@php
    $def     = $catalog[$key];
    $usesDates = $def[2];
    $groups  = $def[3];
    $fmt = function ($value, $type) {
        return match ($type) {
            'money' => \App\Support\Ui::num($value),
            'm3'    => \App\Support\Ui::num($value, 3),
            'int'   => number_format((int) $value, 0, ',', ' '),
            default => $value === null || $value === '' ? '—' : $value,
        };
    };
    $query = request()->query();
@endphp

@section('content')
<div class="sg-pagehead d-print-none">
    <div>
        <h1>Relatórios</h1>
        <p>{{ $def[1] }}</p>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('reports.export', $query) }}" class="btn btn-outline-primary"><i class="bi bi-file-earmark-spreadsheet me-1"></i>Exportar CSV</a>
        <button type="button" class="btn btn-outline-secondary" onclick="window.print()"><i class="bi bi-printer me-1"></i>Imprimir</button>
    </div>
</div>

<form method="GET" class="row g-2 mb-3 d-print-none">
    <div class="col-md-4">
        <select name="r" class="form-select" aria-label="Relatório" onchange="this.form.submit()">
            @foreach ($catalog as $k => $c) <option value="{{ $k }}" @selected($key === $k)>{{ $c[0] }}</option> @endforeach
        </select>
    </div>
    @if ($groups)
        <div class="col-6 col-md-2">
            <select name="group" class="form-select" aria-label="Agrupar">
                @foreach ($groups as $gk => $gl) <option value="{{ $gk }}" @selected($group === $gk)>{{ $gl }}</option> @endforeach
            </select>
        </div>
    @endif
    @if ($usesDates)
        <div class="col-6 col-md-2"><input type="date" name="from" value="{{ $from->toDateString() }}" class="form-control" aria-label="De"></div>
        <div class="col-6 col-md-2"><input type="date" name="to" value="{{ $to->toDateString() }}" class="form-control" aria-label="Até"></div>
    @endif
    <div class="col-6 col-md-2 d-grid"><button class="btn btn-primary" type="submit">Ver relatório</button></div>
</form>

<div class="card">
    <div class="card-header">
        {{ $result['title'] }}
        @if ($usesDates) <span class="text-muted fw-normal small ms-2">{{ $from->format('d/m/Y') }} a {{ $to->format('d/m/Y') }}</span>
        @else <span class="text-muted fw-normal small ms-2">situação em {{ now()->format('d/m/Y') }}</span> @endif
    </div>
    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    @foreach ($result['columns'] as $col)
                        <th class="{{ in_array($col['type'], ['money', 'm3', 'int'], true) ? 'num' : '' }}">{{ $col['label'] }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
            @forelse ($result['rows'] as $row)
                <tr>
                    @foreach ($result['columns'] as $col)
                        <td class="{{ in_array($col['type'], ['money', 'm3', 'int'], true) ? 'num' : '' }}">{{ $fmt($row[$col['key']] ?? null, $col['type']) }}</td>
                    @endforeach
                </tr>
            @empty
                <tr><td colspan="{{ count($result['columns']) }}" class="sg-empty">Sem dados para este relatório e período.</td></tr>
            @endforelse
            </tbody>
            @if ($result['totals'] && count($result['rows']))
                <tfoot>
                    <tr class="fw-bold">
                        @foreach ($result['columns'] as $i => $col)
                            <td class="{{ in_array($col['type'], ['money', 'm3', 'int'], true) ? 'num' : '' }}">
                                @if ($i === 0) Total @elseif (isset($result['totals'][$col['key']])) {{ $fmt($result['totals'][$col['key']], $col['type']) }} @endif
                            </td>
                        @endforeach
                    </tr>
                </tfoot>
            @endif
        </table>
    </div>
</div>
@endsection
