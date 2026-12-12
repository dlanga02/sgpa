@extends('layouts.app')

@php $editing = $customer->exists; @endphp

@section('title', $editing ? 'Editar consumidor' : 'Novo consumidor')

@section('content')
<div class="sg-pagehead">
    <div>
        <h1>{{ $editing ? 'Editar consumidor' : 'Novo consumidor' }}</h1>
        <p>{{ $editing ? $customer->customer_code : 'O código do consumidor é gerado automaticamente ao guardar.' }}</p>
    </div>
    <a href="{{ $editing ? route('customers.show', $customer) : route('customers.index') }}" class="btn btn-outline-secondary">Voltar</a>
</div>

<form method="POST" action="{{ $editing ? route('customers.update', $customer) : route('customers.store') }}" novalidate>
    @csrf
    @if ($editing) @method('PUT') @endif

    <div class="card mb-3" style="max-width: 900px;">
        <div class="card-header">Identificação</div>
        <div class="card-body p-4">
            <div class="row g-3">
                <div class="col-md-8">
                    <label for="full_name" class="form-label">Nome completo</label>
                    <input id="full_name" name="full_name" value="{{ old('full_name', $customer->full_name) }}" class="form-control @error('full_name') is-invalid @enderror" required autofocus>
                    @error('full_name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-md-4">
                    <label for="status" class="form-label">Estado</label>
                    <select id="status" name="status" class="form-select @error('status') is-invalid @enderror">
                        @foreach ($statuses as $key => $label)
                            <option value="{{ $key }}" @selected(old('status', $customer->status ?: 'activo') === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('status') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-md-4">
                    <label for="document_type" class="form-label">Tipo de documento</label>
                    <select id="document_type" name="document_type" class="form-select @error('document_type') is-invalid @enderror">
                        <option value="">Sem documento</option>
                        @foreach ($docTypes as $t)
                            <option value="{{ $t }}" @selected(old('document_type', $customer->document_type) === $t)>{{ $t }}</option>
                        @endforeach
                    </select>
                    @error('document_type') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-md-4">
                    <label for="document_number" class="form-label">Número do documento</label>
                    <input id="document_number" name="document_number" value="{{ old('document_number', $customer->document_number) }}" class="form-control @error('document_number') is-invalid @enderror">
                    @error('document_number') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-md-4">
                    <label for="nuit" class="form-label">NUIT <span class="text-muted fw-normal">(opcional)</span></label>
                    <input id="nuit" name="nuit" inputmode="numeric" maxlength="9" value="{{ old('nuit', $customer->nuit) }}" class="form-control @error('nuit') is-invalid @enderror">
                    @error('nuit') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
            </div>
        </div>
    </div>

    <div class="card mb-3" style="max-width: 900px;">
        <div class="card-header">Contactos</div>
        <div class="card-body p-4">
            <div class="row g-3">
                <div class="col-md-4">
                    <label for="phone" class="form-label">Telefone</label>
                    <input id="phone" name="phone" value="{{ old('phone', $customer->phone) }}" class="form-control @error('phone') is-invalid @enderror">
                    @error('phone') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-md-4">
                    <label for="alternate_phone" class="form-label">Telefone alternativo</label>
                    <input id="alternate_phone" name="alternate_phone" value="{{ old('alternate_phone', $customer->alternate_phone) }}" class="form-control @error('alternate_phone') is-invalid @enderror">
                    @error('alternate_phone') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-md-4">
                    <label for="email" class="form-label">Email</label>
                    <input id="email" type="email" name="email" value="{{ old('email', $customer->email) }}" class="form-control @error('email') is-invalid @enderror">
                    @error('email') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
            </div>
        </div>
    </div>

    <div class="card mb-3" style="max-width: 900px;">
        <div class="card-header">Localização</div>
        <div class="card-body p-4">
            <div class="row g-3">
                <div class="col-md-4">
                    <label for="province" class="form-label">Província</label>
                    <select id="province" name="province" class="form-select @error('province') is-invalid @enderror">
                        <option value="">Escolha a província</option>
                        @foreach ($provinces as $p)
                            <option value="{{ $p }}" @selected(old('province', $customer->province) === $p)>{{ $p }}</option>
                        @endforeach
                    </select>
                    @error('province') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-md-4">
                    <label for="district" class="form-label">Distrito</label>
                    <input id="district" name="district" value="{{ old('district', $customer->district) }}" class="form-control @error('district') is-invalid @enderror">
                    @error('district') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-md-4">
                    <label for="neighborhood" class="form-label">Bairro</label>
                    <input id="neighborhood" name="neighborhood" value="{{ old('neighborhood', $customer->neighborhood) }}" class="form-control @error('neighborhood') is-invalid @enderror" required>
                    @error('neighborhood') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-md-4">
                    <label for="quarter" class="form-label">Quarteirão</label>
                    <input id="quarter" name="quarter" value="{{ old('quarter', $customer->quarter) }}" class="form-control @error('quarter') is-invalid @enderror">
                    @error('quarter') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-md-8">
                    <label for="address" class="form-label">Endereço</label>
                    <input id="address" name="address" value="{{ old('address', $customer->address) }}" class="form-control @error('address') is-invalid @enderror">
                    @error('address') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
            </div>
        </div>
    </div>

    <div class="d-flex gap-2">
        <button type="submit" class="btn btn-primary">{{ $editing ? 'Guardar alterações' : 'Criar consumidor' }}</button>
        <a href="{{ $editing ? route('customers.show', $customer) : route('customers.index') }}" class="btn btn-outline-secondary">Cancelar</a>
    </div>
</form>
@endsection
