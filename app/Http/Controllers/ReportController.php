<?php

namespace App\Http\Controllers;

use App\Services\ReportService;
use Carbon\Carbon;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    public function index(Request $request, ReportService $reports)
    {
        [$key, $from, $to, $group] = $this->params($request);

        return view('reports.index', [
            'catalog' => ReportService::REPORTS,
            'key'     => $key,
            'from'    => $from,
            'to'      => $to,
            'group'   => $group,
            'result'  => $reports->run($key, $from, $to, $group),
        ]);
    }

    /** Exporta o relatório em CSV (separador ";" e UTF-8 com BOM, para abrir bem no Excel). */
    public function export(Request $request, ReportService $reports)
    {
        [$key, $from, $to, $group] = $this->params($request);
        $result = $reports->run($key, $from, $to, $group);

        $name = 'relatorio-' . $key . '-' . now()->format('Ymd-His') . '.csv';

        return response()->streamDownload(function () use ($result) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");

            fputcsv($out, array_column($result['columns'], 'label'), ';');

            foreach ($result['rows'] as $row) {
                fputcsv($out, array_map(fn ($c) => $this->csvValue($row[$c['key']] ?? '', $c['type']), $result['columns']), ';');
            }

            if ($result['totals']) {
                fputcsv($out, array_map(fn ($i, $c) => $i === 0 ? 'Total' : (isset($result['totals'][$c['key']]) ? $this->csvValue($result['totals'][$c['key']], $c['type']) : ''),
                    array_keys($result['columns']), $result['columns']), ';');
            }

            fclose($out);
        }, $name, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** @return array{0: string, 1: Carbon, 2: Carbon, 3: ?string} */
    private function params(Request $request): array
    {
        $key = array_key_exists($request->input('r'), ReportService::REPORTS) ? $request->input('r') : 'receitas';

        $from = $this->date($request->input('from'), now()->startOfMonth());
        $to   = $this->date($request->input('to'), now());

        if ($from->gt($to)) {
            [$from, $to] = [$to, $from];
        }

        $options = ReportService::REPORTS[$key][3];
        $group   = $options ? (array_key_exists($request->input('group'), $options) ? $request->input('group') : array_key_first($options)) : null;

        return [$key, $from, $to, $group];
    }

    private function date($value, Carbon $default): Carbon
    {
        try {
            return $value ? Carbon::parse($value) : $default;
        } catch (\Throwable $e) {
            return $default;
        }
    }

    private function csvValue($value, string $type): string
    {
        return match ($type) {
            'money' => number_format((float) $value, 2, ',', ''),
            'm3'    => number_format((float) $value, 3, ',', ''),
            'int'   => (string) (int) $value,
            default => (string) $value,
        };
    }
}
