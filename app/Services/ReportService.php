<?php

namespace App\Services;

use App\Models\WaterConnection;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Relatórios administrativos e financeiros.
 * Cada relatório devolve colunas e linhas num formato único, que a view mostra
 * em tabela e o controller exporta para CSV.
 */
class ReportService
{
    /** chave => [título, descrição, usa datas?, opções de agrupamento] */
    public const REPORTS = [
        'receitas'     => ['Receitas', 'Pagamentos confirmados, por dia, mês ou ano.', true, ['day' => 'Por dia', 'month' => 'Por mês', 'year' => 'Por ano']],
        'facturas'     => ['Facturas por estado', 'Facturas emitidas, pagas, vencidas e anuladas.', true, []],
        'consumo'      => ['Consumo de água', 'Metros cúbicos consumidos nas leituras válidas.', true, ['neighborhood' => 'Por bairro', 'period' => 'Por período', 'customer' => 'Por consumidor', 'connection' => 'Por ligação']],
        'leituras'     => ['Leituras', 'Registadas, estimadas, anormais, anuladas e pendentes.', true, []],
        'dividas'      => ['Dívidas por consumidor', 'Situação actual das facturas por pagar.', false, []],
        'pagamentos'   => ['Pagamentos por método e operador', 'Recebido e estornado.', true, ['method' => 'Por método', 'operator' => 'Por operador']],
        'cortes'       => ['Cortes e restabelecimentos', 'Ordens, execuções e restabelecimentos por mês.', true, []],
        'consumidores' => ['Consumidores', 'Situação actual, por bairro ou por estado.', false, ['neighborhood' => 'Por bairro', 'status' => 'Por estado']],
    ];

    /**
     * @return array{title: string, columns: array<int, array{key: string, label: string, type: string}>, rows: array<int, array<string, mixed>>, totals: array<string, float>}
     */
    public function run(string $key, Carbon $from, Carbon $to, ?string $group = null): array
    {
        $from = $from->copy()->startOfDay();
        $to   = $to->copy()->endOfDay();

        $result = match ($key) {
            'receitas'     => $this->receitas($from, $to, $group),
            'facturas'     => $this->facturas($from, $to),
            'consumo'      => $this->consumo($from, $to, $group),
            'leituras'     => $this->leituras($from, $to),
            'dividas'      => $this->dividas(),
            'pagamentos'   => $this->pagamentos($from, $to, $group),
            'cortes'       => $this->cortes($from, $to),
            'consumidores' => $this->consumidores($group),
        };

        $rows   = array_map(fn ($r) => (array) $r, $result['rows']);
        $totals = [];

        foreach ($result['columns'] as $col) {
            if (! empty($col['sum'])) {
                $totals[$col['key']] = round(array_sum(array_map(fn ($r) => (float) ($r[$col['key']] ?? 0), $rows)), 3);
            }
        }

        return [
            'title'   => self::REPORTS[$key][0],
            'columns' => $result['columns'],
            'rows'    => $rows,
            'totals'  => $totals,
        ];
    }

    private function col(string $key, string $label, string $type = 'text', bool $sum = false): array
    {
        return ['key' => $key, 'label' => $label, 'type' => $type, 'sum' => $sum];
    }

    private function receitas(Carbon $from, Carbon $to, ?string $group): array
    {
        $expr = match ($group) {
            'year'  => 'YEAR(payment_date)',
            'month' => "DATE_FORMAT(payment_date, '%Y-%m')",
            default => 'DATE(payment_date)',
        };

        $rows = DB::table('payments')
            ->selectRaw("$expr as period, COUNT(*) as n, SUM(amount) as total")
            ->where('status', 'confirmado')
            ->whereBetween('payment_date', [$from, $to])
            ->groupBy('period')->orderBy('period')->get()->all();

        return ['columns' => [
            $this->col('period', 'Período'), $this->col('n', 'Pagamentos', 'int', true), $this->col('total', 'Valor (MT)', 'money', true),
        ], 'rows' => $rows];
    }

    private function facturas(Carbon $from, Carbon $to): array
    {
        $rows = DB::table('invoices')
            ->selectRaw('status, COUNT(*) as n, SUM(total_amount) as total, SUM(balance) as balance')
            ->whereBetween('issue_date', [$from->toDateString(), $to->toDateString()])
            ->groupBy('status')->orderBy('status')->get()->all();

        return ['columns' => [
            $this->col('status', 'Estado'), $this->col('n', 'Facturas', 'int', true),
            $this->col('total', 'Total (MT)', 'money', true), $this->col('balance', 'Por receber (MT)', 'money', true),
        ], 'rows' => $rows];
    }

    private function consumo(Carbon $from, Carbon $to, ?string $group): array
    {
        [$label, $head] = match ($group) {
            'period'     => ['r.billing_period', 'Período'],
            'customer'   => ["CONCAT(cu.customer_code, ' · ', cu.full_name)", 'Consumidor'],
            'connection' => ['c.connection_code', 'Ligação'],
            default      => ["COALESCE(NULLIF(c.neighborhood, ''), 'Sem bairro')", 'Bairro'],
        };

        $rows = DB::table('meter_readings as r')
            ->join('water_connections as c', 'c.id', '=', 'r.connection_id')
            ->leftJoin('customers as cu', 'cu.id', '=', 'c.customer_id')
            ->selectRaw("$label as label, COUNT(*) as n, SUM(r.consumption) as m3, AVG(r.consumption) as avg_m3")
            ->where('r.status', 'valida')
            ->whereBetween('r.reading_date', [$from->toDateString(), $to->toDateString()])
            ->groupBy('label')->orderByDesc('m3')->limit(1000)->get()->all();

        return ['columns' => [
            $this->col('label', $head), $this->col('n', 'Leituras', 'int', true),
            $this->col('m3', 'Consumo (m³)', 'm3', true), $this->col('avg_m3', 'Média por leitura (m³)', 'm3'),
        ], 'rows' => $rows];
    }

    private function leituras(Carbon $from, Carbon $to): array
    {
        $range = fn () => DB::table('meter_readings')->whereBetween('reading_date', [$from->toDateString(), $to->toDateString()]);
        $month = $to->format('Y-m');

        $pending = WaterConnection::where('status', 'activa')
            ->whereHas('activeMeter')
            ->whereDoesntHave('readings', fn ($q) => $q->where('billing_period', $month)->where('status', 'valida'))
            ->count();

        $rows = [
            ['label' => 'Leituras reais registadas',       'n' => $range()->where('status', 'valida')->where('reading_type', 'real')->count()],
            ['label' => 'Leituras estimadas',              'n' => $range()->where('status', 'valida')->where('reading_type', 'estimada')->count()],
            ['label' => 'Leituras anormais',               'n' => $range()->where('status', 'valida')->where('is_abnormal', 1)->count()],
            ['label' => 'Leituras anuladas',               'n' => $range()->where('status', 'anulada')->count()],
            ['label' => "Ligações sem leitura em $month (pendentes)", 'n' => $pending],
        ];

        return ['columns' => [$this->col('label', 'Indicador'), $this->col('n', 'Quantidade', 'int')], 'rows' => $rows];
    }

    private function dividas(): array
    {
        \App\Models\Invoice::markOverdue();

        $rows = DB::table('invoices as i')
            ->join('customers as cu', 'cu.id', '=', 'i.customer_id')
            ->selectRaw("CONCAT(cu.customer_code, ' · ', cu.full_name) as label, COALESCE(cu.phone, '') as phone, COUNT(*) as n, "
                . "MIN(i.due_date) as oldest, SUM(CASE WHEN i.status = 'vencida' THEN i.balance ELSE 0 END) as overdue, SUM(i.balance) as total")
            ->whereIn('i.status', ['pendente', 'parcial', 'vencida'])
            ->where('i.balance', '>', 0)
            ->groupBy('cu.id', 'cu.customer_code', 'cu.full_name', 'cu.phone')
            ->orderByDesc('total')->limit(2000)->get()->all();

        return ['columns' => [
            $this->col('label', 'Consumidor'), $this->col('phone', 'Telefone'), $this->col('n', 'Facturas', 'int', true),
            $this->col('oldest', 'Mais antiga'), $this->col('overdue', 'Vencido (MT)', 'money', true), $this->col('total', 'Total em dívida (MT)', 'money', true),
        ], 'rows' => $rows];
    }

    private function pagamentos(Carbon $from, Carbon $to, ?string $group): array
    {
        $byOperator = $group === 'operator';

        $query = DB::table('payments as p')
            ->selectRaw(($byOperator ? "COALESCE(u.name, 'Sem operador')" : 'p.payment_method') . ' as label, '
                . "SUM(CASE WHEN p.status = 'confirmado' THEN 1 ELSE 0 END) as n, "
                . "SUM(CASE WHEN p.status = 'confirmado' THEN p.amount ELSE 0 END) as total, "
                . "SUM(CASE WHEN p.status = 'estornado' THEN p.amount ELSE 0 END) as reversed")
            ->whereBetween('p.payment_date', [$from, $to]);

        if ($byOperator) {
            $query->leftJoin('users as u', 'u.id', '=', 'p.received_by');
        }

        $rows = $query->groupBy('label')->orderByDesc('total')->get()->all();

        return ['columns' => [
            $this->col('label', $byOperator ? 'Operador' : 'Método'), $this->col('n', 'Pagamentos', 'int', true),
            $this->col('total', 'Recebido (MT)', 'money', true), $this->col('reversed', 'Estornado (MT)', 'money', true),
        ], 'rows' => $rows];
    }

    private function cortes(Carbon $from, Carbon $to): array
    {
        $by = fn (string $table, string $column) => DB::table($table)
            ->selectRaw("DATE_FORMAT($column, '%Y-%m') as m, COUNT(*) as n")
            ->whereNotNull($column)->whereBetween($column, [$from, $to])
            ->groupBy('m')->pluck('n', 'm')->all();

        $ordered = $by('disconnections', 'created_at');
        $done    = $by('disconnections', 'executed_at');
        $back    = $by('reconnections', 'executed_at');

        $months = array_unique(array_merge(array_keys($ordered), array_keys($done), array_keys($back)));
        sort($months);

        $rows = array_map(fn ($m) => [
            'month' => $m, 'ordered' => $ordered[$m] ?? 0, 'done' => $done[$m] ?? 0, 'back' => $back[$m] ?? 0,
        ], $months);

        return ['columns' => [
            $this->col('month', 'Mês'), $this->col('ordered', 'Cortes ordenados', 'int', true),
            $this->col('done', 'Cortes executados', 'int', true), $this->col('back', 'Restabelecimentos', 'int', true),
        ], 'rows' => $rows];
    }

    private function consumidores(?string $group): array
    {
        if ($group === 'status') {
            $rows = DB::table('customers')->selectRaw('status as label, COUNT(*) as n')->groupBy('status')->orderBy('status')->get()->all();

            return ['columns' => [$this->col('label', 'Estado'), $this->col('n', 'Consumidores', 'int', true)], 'rows' => $rows];
        }

        $rows = DB::table('customers')
            ->selectRaw("COALESCE(NULLIF(neighborhood, ''), 'Sem bairro') as label, "
                . "SUM(CASE WHEN status = 'activo' THEN 1 ELSE 0 END) as active, "
                . "SUM(CASE WHEN status = 'suspenso' THEN 1 ELSE 0 END) as suspended, "
                . "SUM(CASE WHEN status = 'inactivo' THEN 1 ELSE 0 END) as inactive, COUNT(*) as n")
            ->groupBy('label')->orderByDesc('n')->get()->all();

        return ['columns' => [
            $this->col('label', 'Bairro'), $this->col('active', 'Activos', 'int', true), $this->col('suspended', 'Suspensos', 'int', true),
            $this->col('inactive', 'Inactivos', 'int', true), $this->col('n', 'Total', 'int', true),
        ], 'rows' => $rows];
    }
}
