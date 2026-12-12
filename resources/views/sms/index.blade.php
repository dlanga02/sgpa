@extends('layouts.app')

@section('title', 'SMS enviados')

@php $pill = ['pendente' => 'warn', 'enviado' => 'ok', 'simulado' => 'off', 'falhou' => 'bad']; @endphp

@section('content')
<div class="sg-pagehead">
    <div>
        <h1>SMS aos consumidores</h1>
        <p>Confirmações de pagamento e avisos de comprovativos não aceites.</p>
    </div>
    <a href="{{ route('proofs.index') }}" class="btn btn-outline-secondary">Voltar aos comprovativos</a>
</div>

@if ($driver !== 'http')
    <div class="alert alert-warning"><i class="bi bi-exclamation-triangle-fill me-2"></i>O serviço de SMS ainda não está configurado: as mensagens ficam <strong>registadas</strong> mas <strong>não são enviadas</strong>. Veja as instruções de configuração do SMS no ficheiro <code>.env</code>.</div>
@endif

<form method="GET" class="row g-2 mb-3">
    <div class="col-8 col-md-4">
        <select name="status" class="form-select" aria-label="Estado">
            <option value="">Todos os estados</option>
            @foreach (\App\Models\SmsMessage::STATUSES as $k => $l) <option value="{{ $k }}" @selected(request('status') === $k)>{{ $l }}</option> @endforeach
        </select>
    </div>
    <div class="col-4 col-md-2 d-grid"><button class="btn btn-outline-primary" type="submit">Filtrar</button></div>
</form>

<div class="card">
    <div class="table-responsive">
        <table class="table">
            <thead><tr><th>Data</th><th>Consumidor</th><th>Telefone</th><th>Mensagem</th><th>Estado</th></tr></thead>
            <tbody>
            @forelse ($items as $s)
                <tr>
                    <td class="text-nowrap">{{ \App\Support\Ui::date($s->created_at, 'd/m/Y H:i') }}</td>
                    <td>{{ $s->customer?->full_name }}<div class="text-muted small">{{ $s->customer?->customer_code }}</div></td>
                    <td class="text-nowrap">{{ $s->phone }}</td>
                    <td style="max-width: 420px;">{{ $s->body }}@if ($s->status === 'falhou' && $s->response)<div class="small text-danger">{{ $s->response }}</div>@endif</td>
                    <td><span class="sg-pill {{ $pill[$s->status] ?? 'off' }}">{{ \App\Models\SmsMessage::STATUSES[$s->status] ?? $s->status }}</span></td>
                </tr>
            @empty
                <tr><td colspan="5" class="sg-empty">Ainda não há SMS.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-3">{{ $items->links() }}</div>
@endsection
