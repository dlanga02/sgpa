<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="utf-8">
    <title>Recibo {{ $receipt->receipt_number }}</title>
    <style>
        body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 10.5px; color: #0F2A33; margin: 20px; }
        h1 { font-size: 17px; margin: 0; color: #0B4F5C; }
        table { width: 100%; border-collapse: collapse; }
        th { text-align: left; font-size: 9.5px; color: #5B7580; border-bottom: 1px solid #D5E1E5; padding: 4px; }
        td { padding: 4px; border-bottom: 1px solid #EEF3F5; vertical-align: top; }
        .r { text-align: right; white-space: nowrap; }
        .muted { color: #5B7580; }
        .head td { border: 0; padding: 0; }
        .box { border: 1px solid #D5E1E5; padding: 7px 9px; margin-top: 8px; }
        .amount { font-size: 16px; font-weight: bold; color: #0B4F5C; }
        .void { color: #C93C4A; font-size: 20px; font-weight: bold; letter-spacing: 3px; }
        .sign td { border: 0; padding-top: 26px; }
    </style>
</head>
<body>
    <table class="head">
        <tr>
            <td>
                <h1>{{ $org['name'] }}</h1>
                <div class="muted">
                    @if ($org['nuit']) NUIT {{ $org['nuit'] }} · @endif {{ $org['address'] }}
                    @if ($org['phone']) · {{ $org['phone'] }} @endif
                </div>
            </td>
            <td class="r">
                <div style="font-size: 15px; font-weight: bold;">RECIBO</div>
                <div>{{ $receipt->receipt_number }}</div>
                @if ($payment->status === 'estornado') <div class="void">ESTORNADO</div> @endif
            </td>
        </tr>
    </table>

    <div class="box">
        <table class="head">
            <tr>
                <td>
                    Recebemos de <strong>{{ $payment->customer?->full_name }}</strong> ({{ $payment->customer?->customer_code }})<br>
                    Método: {{ $payment->payment_method }}@if ($payment->transaction_reference) · ref. {{ $payment->transaction_reference }}@endif<br>
                    Data: {{ \App\Support\Ui::date($payment->payment_date, 'd/m/Y H:i') }} · pagamento {{ $payment->payment_number }}
                </td>
                <td class="r"><div class="amount">{{ \App\Support\Ui::mt($payment->amount) }}</div></td>
            </tr>
        </table>
    </div>

    <table style="margin-top: 8px;">
        <thead><tr><th>Factura</th><th>Período</th><th class="r">Valor pago</th><th class="r">Saldo da factura</th></tr></thead>
        <tbody>
        @foreach ($payment->allocations as $a)
            <tr>
                <td>{{ $a->invoice?->invoice_number }}</td>
                <td>{{ $a->invoice?->billing_period }}</td>
                <td class="r">{{ \App\Support\Ui::num($a->amount_allocated) }}</td>
                <td class="r">{{ \App\Support\Ui::num($a->invoice?->balance ?? 0) }}</td>
            </tr>
        @endforeach
        @if ($payment->unallocated_amount > 0)
            <tr><td colspan="2">Pagamento antecipado (a abater à próxima factura)</td><td class="r">{{ \App\Support\Ui::num($payment->unallocated_amount) }}</td><td></td></tr>
        @endif
        </tbody>
    </table>

    <div class="box">
        Saldo total em dívida do consumidor: <strong>{{ \App\Support\Ui::mt($balance) }}</strong>
        <span class="muted">(à data de impressão)</span>
    </div>

    <table class="sign">
        <tr>
            <td class="muted">Operador: {{ $payment->receiver?->name ?? '—' }}</td>
            <td class="r muted">Emitido em {{ \App\Support\Ui::date($receipt->issued_at, 'd/m/Y H:i') }}</td>
        </tr>
    </table>
</body>
</html>
