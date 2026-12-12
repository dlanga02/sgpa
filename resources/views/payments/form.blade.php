@extends('layouts.app')

@section('title', 'Registar pagamento')

@section('content')
<div class="sg-pagehead">
    <div>
        <h1>Registar pagamento</h1>
        <p>O recibo é emitido automaticamente depois de confirmar.</p>
    </div>
    <a href="{{ route('payments.index') }}" class="btn btn-outline-secondary">Voltar</a>
</div>

<form method="POST" action="{{ route('payments.store') }}" novalidate
      x-data="paymentForm(@js($selected), @js(route('payments.openInvoices')), {
          amount: @js(old('amount', '')),
          method: @js(old('payment_method', $methods[0] ?? '')),
          selected: @js(array_map('strval', (array) old('invoice_ids', $preselected))),
          cash: @js($cashMethod)
      })"
      @lookup-picked.window="if ($event.detail.name === 'customer_id') pick($event.detail.item)"
      @lookup-cleared.window="if ($event.detail.name === 'customer_id') reset()"
      @submit="busy = true">
    @csrf
    <input type="hidden" name="idempotency_key" value="{{ $key }}">

    <div class="card mb-3" style="max-width: 900px;">
        <div class="card-header">Consumidor</div>
        <div class="card-body p-4">
            @include('partials.lookup', [
                'name'        => 'customer_id',
                'url'         => route('customers.lookup'),
                'selected'    => $selected,
                'placeholder' => 'Pesquise por nome, código, NUIT ou telefone',
                'invalid'     => $errors->has('customer_id'),
            ])
            @error('customer_id') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
        </div>
    </div>

    <div class="card mb-3" style="max-width: 900px;" x-show="customer" x-cloak>
        <div class="card-header d-flex justify-content-between align-items-center">
            <span>Facturas por pagar</span>
            <span class="small text-muted" x-show="advance > 0">Crédito antecipado: <strong x-text="fmt(advance)"></strong> MT</span>
        </div>
        <div class="list-group list-group-flush">
            <template x-for="inv in invoices" :key="inv.id">
                <label class="list-group-item d-flex align-items-center gap-3">
                    <input class="form-check-input mt-0" type="checkbox" name="invoice_ids[]" :value="String(inv.id)" x-model="selected">
                    <span class="flex-grow-1">
                        <span class="fw-semibold" x-text="inv.number"></span>
                        <span class="text-muted small ms-2" x-text="inv.period + ' · vence em ' + inv.due"></span>
                        <span class="sg-pill bad ms-2" x-show="inv.status === 'vencida'">Vencida</span>
                    </span>
                    <span class="fw-semibold" x-text="fmt(inv.balance) + ' MT'"></span>
                </label>
            </template>
            <div class="list-group-item sg-empty" x-show="loaded && invoices.length === 0">Este consumidor não tem facturas por pagar.</div>
        </div>
        <div class="card-body py-2 small text-muted" x-show="invoices.length > 0">
            Sem escolher nenhuma, o valor é aplicado primeiro às facturas mais antigas.
            Total por pagar: <strong x-text="fmt(allTotal) + ' MT'"></strong>
            <span x-show="selected.length > 0"> · seleccionado: <strong x-text="fmt(selectedTotal) + ' MT'"></strong></span>
        </div>
    </div>

    <div class="card mb-3" style="max-width: 900px;">
        <div class="card-header">Pagamento</div>
        <div class="card-body p-4">
            <div class="row g-3">
                <div class="col-md-4">
                    <label for="amount" class="form-label">Valor recebido (MT)</label>
                    <input id="amount" name="amount" type="number" step="0.01" min="0.01" x-model="amount" class="form-control @error('amount') is-invalid @enderror">
                    @error('amount') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                    <button type="button" class="btn btn-link btn-sm px-0" x-show="target > 0" @click="amount = target.toFixed(2)">Pagar <span x-text="fmt(target)"></span> MT</button>
                    <div class="form-text text-warning-emphasis" x-show="over > 0.004">Sobram <span x-text="fmt(over)"></span> MT, que ficam como pagamento antecipado.</div>
                </div>
                <div class="col-md-4">
                    <label for="payment_method" class="form-label">Método</label>
                    <select id="payment_method" name="payment_method" x-model="method" class="form-select @error('payment_method') is-invalid @enderror">
                        @foreach ($methods as $m) <option value="{{ $m }}">{{ $m }}</option> @endforeach
                    </select>
                    @error('payment_method') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-md-4">
                    <label for="transaction_reference" class="form-label">Referência <span class="text-muted fw-normal" x-show="method === cash">(opcional)</span></label>
                    <input id="transaction_reference" name="transaction_reference" value="{{ old('transaction_reference') }}" class="form-control @error('transaction_reference') is-invalid @enderror" :placeholder="method === cash ? '' : 'Obrigatória'">
                    @error('transaction_reference') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-12">
                    <label for="notes" class="form-label">Observações</label>
                    <input id="notes" name="notes" value="{{ old('notes') }}" class="form-control">
                </div>
            </div>
        </div>
    </div>

    <div class="d-flex gap-2">
        <button type="submit" class="btn btn-primary" :disabled="busy">Confirmar pagamento</button>
        <a href="{{ route('payments.index') }}" class="btn btn-outline-secondary">Cancelar</a>
    </div>
</form>

<script>
    function paymentForm(selectedCustomer, url, init) {
        return {
            customer: selectedCustomer ? selectedCustomer.id : null,
            invoices: [], advance: 0, loaded: false, busy: false,
            amount: init.amount, method: init.method, selected: init.selected, cash: init.cash,
            init() { if (this.customer) this.load(); },
            fmt(v) { return Number(v).toLocaleString('pt-PT', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); },
            get allTotal() { return this.invoices.reduce((s, i) => s + i.balance, 0); },
            get selectedTotal() { return this.invoices.filter(i => this.selected.includes(String(i.id))).reduce((s, i) => s + i.balance, 0); },
            get target() { return this.selected.length ? this.selectedTotal : this.allTotal; },
            get over() { const a = parseFloat(this.amount); return isNaN(a) ? 0 : a - this.target; },
            pick(item) { this.customer = item.id; this.selected = []; this.load(); },
            reset() { this.customer = null; this.invoices = []; this.selected = []; this.advance = 0; this.loaded = false; },
            async load() {
                this.loaded = false;
                try {
                    const res = await fetch(url + '?customer=' + this.customer, { headers: { 'Accept': 'application/json' } });
                    const data = await res.json();
                    this.invoices = data.invoices; this.advance = data.advance;
                } catch (e) { this.invoices = []; }
                this.loaded = true;
            }
        };
    }
</script>
@endsection
