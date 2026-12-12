@extends('layouts.app')

@section('title', 'Configurações')

@section('content')
<div class="sg-pagehead">
    <div>
        <h1>Configurações</h1>
        <p>Regras de facturação, multas, leituras e pagamentos. As alterações ficam registadas na auditoria.</p>
    </div>
</div>

<form method="POST" action="{{ route('settings.update') }}" novalidate>
    @csrf @method('PUT')

    @foreach ($groups as $title => $fields)
        <div class="card mb-3" style="max-width: 900px;">
            <div class="card-header">{{ $title }}</div>
            <div class="card-body p-4">
                <div class="row g-3">
                    @foreach ($fields as $key => [$label, $type, $rules, $hint])
                        @php $name = str_replace('.', '__', $key); @endphp
                        @if ($type === 'bool')
                            <div class="col-12">
                                <input type="hidden" name="{{ $name }}" value="0">
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" role="switch" id="{{ $name }}" name="{{ $name }}" value="1" @checked((string) old($name, $values[$key]) === '1')>
                                    <label class="form-check-label fw-semibold" for="{{ $name }}">{{ $label }}</label>
                                </div>
                                @if ($hint) <div class="form-text">{{ $hint }}</div> @endif
                            </div>
                        @else
                            <div class="{{ in_array($key, ['payments.methods', 'org.address', 'org.name']) ? 'col-12' : 'col-md-6' }}">
                                <label for="{{ $name }}" class="form-label">{{ $label }}</label>
                                <input id="{{ $name }}" name="{{ $name }}" type="{{ $type }}" @if ($type === 'number') step="0.01" @endif
                                       value="{{ old($name, $values[$key]) }}" class="form-control @error($name) is-invalid @enderror">
                                @if ($hint) <div class="form-text">{{ $hint }}</div> @endif
                                @error($name) <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                        @endif
                    @endforeach
                </div>
            </div>
        </div>
    @endforeach

    <button type="submit" class="btn btn-primary">Guardar configurações</button>
</form>
@endsection
