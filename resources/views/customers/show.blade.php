@extends('layouts.app')

@section('title', $customer->full_name)

@php
    $pill = ['activo' => 'ok', 'suspenso' => 'warn', 'inactivo' => 'off'];
    $row  = fn ($label, $value) => '<div class="col-sm-6"><div class="text-muted small">' . e($label) . '</div><div>' . ($value !== null && $value !== '' ? e($value) : '—') . '</div></div>';
@endphp

@section('content')
<div class="sg-pagehead">
    <div>
        <h1>{{ $customer->full_name }}</h1>
        <p>
            {{ $customer->customer_code }} ·
            <span class="sg-pill {{ $pill[$customer->status] ?? 'off' }}">{{ $statuses[$customer->status] ?? ucfirst($customer->status) }}</span>
        </p>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('customers.index') }}" class="btn btn-outline-secondary">Voltar</a>
        @if (\Illuminate\Support\Facades\Route::has('portal.preview'))
            <a href="{{ route('portal.preview', $customer) }}" class="btn btn-outline-secondary"><i class="bi bi-eye me-1"></i>Ver portal</a>
        @endif
        @can('customers.edit')
            <a href="{{ route('customers.edit', $customer) }}" class="btn btn-primary">Editar</a>
        @endcan
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-7">
        <div class="card mb-3">
            <div class="card-header">Identificação e contactos</div>
            <div class="card-body p-4">
                <div class="row g-3">
                    {!! $row('Tipo de documento', $customer->document_type) !!}
                    {!! $row('Número do documento', $customer->document_number) !!}
                    {!! $row('NUIT', $customer->nuit) !!}
                    {!! $row('Email', $customer->email) !!}
                    {!! $row('Telefone', $customer->phone) !!}
                    {!! $row('Telefone alternativo', $customer->alternate_phone) !!}
                </div>
            </div>
        </div>
        <div class="card">
            <div class="card-header">Localização</div>
            <div class="card-body p-4">
                <div class="row g-3">
                    {!! $row('Província', $customer->province) !!}
                    {!! $row('Distrito', $customer->district) !!}
                    {!! $row('Bairro', $customer->neighborhood) !!}
                    {!! $row('Quarteirão', $customer->quarter) !!}
                    <div class="col-12">
                        <div class="text-muted small">Endereço</div>
                        <div>{{ $customer->address ?: '—' }}</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card mb-3">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span>Ligações de água</span>
                @can('connections.create')
                    <a href="{{ route('connections.create', ['customer' => $customer->id]) }}" class="btn btn-sm btn-outline-primary">Nova ligação</a>
                @endcan
            </div>
            @forelse ($connections as $conn)
                <div class="px-4 py-3 {{ ! $loop->last ? 'border-bottom' : '' }}">
                    <div class="d-flex justify-content-between align-items-start gap-2">
                        <div>
                            <a href="{{ route('connections.show', $conn) }}" class="fw-semibold text-decoration-none">{{ $conn->connection_code }}</a>
                            <div class="text-muted small">{{ $conn->connection_type }} · {{ $conn->address ?: 'sem endereço' }}</div>
                        </div>
                        <span class="sg-pill {{ ['activa' => 'ok', 'suspensa' => 'warn', 'cortada' => 'bad'][$conn->status] ?? 'off' }}">{{ ucfirst($conn->status) }}</span>
                    </div>
                    <div class="small mt-1">
                        @if ($conn->activeMeter)
                            Contador <strong>{{ $conn->activeMeter->meter_number }}</strong>
                        @else
                            <span class="text-muted">Sem contador instalado</span>
                        @endif
                    </div>
                </div>
            @empty
                <div class="sg-empty">Este consumidor ainda não tem ligações.</div>
            @endforelse
        </div>
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span>Facturas</span>
                <span class="small {{ $balance > 0 ? 'text-danger fw-semibold' : 'text-muted' }}">Em dívida: {{ \App\Support\Ui::mt($balance) }}</span>
            </div>
            @forelse ($invoices as $inv)
                <div class="px-4 py-3 {{ ! $loop->last ? 'border-bottom' : '' }}">
                    <div class="d-flex justify-content-between align-items-start gap-2">
                        <div>
                            <a href="{{ route('invoices.show', $inv) }}" class="fw-semibold text-decoration-none">{{ $inv->invoice_number }}</a>
                            <div class="text-muted small">{{ $inv->billing_period }} · vence em {{ \App\Support\Ui::date($inv->due_date) }}</div>
                        </div>
                        <div class="text-end">
                            <div class="fw-semibold">{{ \App\Support\Ui::mt($inv->total_amount) }}</div>
                            {!! \App\Support\Ui::pill('invoice', $inv->status) !!}
                        </div>
                    </div>
                </div>
            @empty
                <div class="sg-empty">Este consumidor ainda não tem facturas.</div>
            @endforelse
            <div class="px-4 py-2 border-top d-flex justify-content-between">
                @can('invoices.view')
                    <a href="{{ route('invoices.index', ['q' => $customer->customer_code]) }}" class="small text-decoration-none">Ver todas as facturas</a>
                @endcan
                @can('payments.create')
                    <a href="{{ route('payments.create', ['customer' => $customer->id]) }}" class="small fw-semibold text-decoration-none">Registar pagamento</a>
                @endcan
            </div>
        </div>
        @can('users.create')
            <div class="card mt-3">
                <div class="card-header">Acesso ao portal</div>
                <div class="card-body p-4">
                    @if (session('portal_password'))
                        <div class="alert alert-success small">
                            Entregue estes dados ao consumidor. A palavra-passe só aparece agora:<br>
                            <strong>{{ session('portal_email') }}</strong> · <code class="fs-6">{{ session('portal_password') }}</code>
                        </div>
                    @endif

                    @if ($portalUser)
                        <div class="small mb-2">
                            <strong>{{ $portalUser->email }}</strong>
                            · {{ $portalUser->is_active ? 'conta activa' : 'conta desactivada' }}<br>
                            <span class="text-muted">Último acesso: {{ $portalUser->last_login_at ? $portalUser->last_login_at->format('d/m/Y H:i') : 'nunca entrou' }}</span>
                        </div>
                        @can('users.edit')
                            <form method="POST" action="{{ route('customers.portal.reset', $customer) }}" onsubmit="return confirm('Repor a palavra-passe deste consumidor?')">
                                @csrf
                                <button class="btn btn-sm btn-outline-secondary" type="submit">Repor palavra-passe</button>
                            </form>
                        @endcan
                    @else
                        <p class="text-muted small">O consumidor ainda não tem acesso ao portal.</p>
                        <form method="POST" action="{{ route('customers.portal.store', $customer) }}">
                            @csrf
                            <input type="email" name="email" value="{{ old('email', $customer->email) }}" class="form-control form-control-sm mb-1 @error('email') is-invalid @enderror" placeholder="Email para entrar no portal">
                            @error('email') <div class="invalid-feedback d-block mb-1">{{ $message }}</div> @enderror
                            <button class="btn btn-sm btn-primary mt-1" type="submit">Criar acesso</button>
                        </form>
                    @endif
                </div>
            </div>
        @endcan

        <p class="text-muted small mt-3 mb-0">Registado em {{ $customer->created_at?->format('d/m/Y H:i') ?? '—' }}</p>
    </div>
</div>
@endsection
