<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="utf-8">
    <title>Factura {{ $invoice->invoice_number }}</title>
    <style>
        body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 11px; color: #0F2A33; margin: 28px; }
        h1 { font-size: 20px; margin: 0; color: #0B4F5C; }
        h2 { font-size: 12px; margin: 18px 0 6px; color: #0B4F5C; border-bottom: 1px solid #D5E1E5; padding-bottom: 3px; }
        table { width: 100%; border-collapse: collapse; }
        th { text-align: left; font-size: 10px; color: #5B7580; border-bottom: 1px solid #D5E1E5; padding: 5px 4px; }
        td { padding: 5px 4px; border-bottom: 1px solid #EEF3F5; vertical-align: top; }
        .r { text-align: right; white-space: nowrap; }
        .muted { color: #5B7580; }
        .head td { border: 0; padding: 0; }
        .total td { border-top: 2px solid #0B4F5C; font-weight: bold; font-size: 13px; }
        .box { border: 1px solid #D5E1E5; padding: 8px 10px; }
        .void { color: #C93C4A; font-size: 22px; font-weight: bold; letter-spacing: 3px; }
    </style>
</head>
<body>
    <table class="head">
        <tr>
            <td>
                <h1>{{ $org['name'] }}</h1>
                <div class="muted">
                    @if ($org['nuit']) NUIT {{ $org['nuit'] }} · @endif
                    {{ $org['address'] }}
                    @if ($org['phone']) · {{ $org['phone'] }} @endif
                    @if ($org['email']) · {{ $org['email'] }} @endif
                </div>
            </td>
            <td class="r">
                <div style="font-size: 16px; font-weight: bold;">FACTURA</div>
                <div>{{ $invoice->invoice_number }}</div>
                @if ($invoice->status === 'anulada') <div class="void">ANULADA</div> @endif
            </td>
        </tr>
    </table>

    <h2>Consumidor</h2>
    <table class="head">
        <tr>
            <td>
                <strong>{{ $invoice->customer?->full_name }}</strong><br>
                Código {{ $invoice->customer?->customer_code }}
                @if ($invoice->customer?->nuit) · NUIT {{ $invoice->customer->nuit }} @endif<br>
                {{ $invoice->connection?->address }}{{ $invoice->connection?->neighborhood ? ', ' . $invoice->connection->neighborhood : '' }}
            </td>
            <td class="r">
                Ligação {{ $invoice->connection?->connection_code }}<br>
                Contador {{ $invoice->reading?->meter?->meter_number ?? '—' }}<br>
                Período {{ $invoice->billing_period }}
            </td>
        </tr>
    </table>

    <h2>Consumo</h2>
    <div class="box">
        Leitura anterior {{ \App\Support\Ui::num($invoice->reading?->previous_reading ?? 0, 3) }} m³ ·
        leitura actual {{ \App\Support\Ui::num($invoice->reading?->current_reading ?? 0, 3) }} m³ ·
        <strong>consumo {{ \App\Support\Ui::num($invoice->consumption, 3) }} m³</strong>
        @if ($invoice->reading?->reading_type === 'estimada') <span class="muted">(estimado)</span> @endif
    </div>

    <h2>Detalhe</h2>
    <table>
        <thead><tr><th>Descrição</th><th class="r">Quantidade</th><th class="r">Preço (MT)</th><th class="r">Valor (MT)</th></tr></thead>
        <tbody>
        @foreach ($invoice->items as $item)
            <tr>
                <td>{{ $item->description }}</td>
                <td class="r">{{ \App\Support\Ui::num($item->quantity, 3) }}</td>
                <td class="r">{{ \App\Support\Ui::num($item->unit_price) }}</td>
                <td class="r">{{ \App\Support\Ui::num($item->amount) }}</td>
            </tr>
        @endforeach
        <tr class="total"><td colspan="3" class="r">Total a pagar</td><td class="r">{{ \App\Support\Ui::mt($invoice->total_amount) }}</td></tr>
        @if ($invoice->paid_amount > 0)
            <tr><td colspan="3" class="r muted">Já pago</td><td class="r">{{ \App\Support\Ui::mt($invoice->paid_amount) }}</td></tr>
            <tr><td colspan="3" class="r muted">Saldo</td><td class="r"><strong>{{ \App\Support\Ui::mt($invoice->balance) }}</strong></td></tr>
        @endif
        </tbody>
    </table>

    <h2>Pagamento</h2>
    <div class="box">
        Data de emissão: {{ \App\Support\Ui::date($invoice->issue_date) }} ·
        <strong>pagar até {{ \App\Support\Ui::date($invoice->due_date) }}</strong><br>
        <span class="muted">Indique o n.º da factura ({{ $invoice->invoice_number }}) ao efectuar o pagamento. Após o vencimento podem ser aplicadas multas.</span>
    </div>
</body>
</html>
