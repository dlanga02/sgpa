<?php

namespace App\Services;

use App\Models\Tariff;
use App\Models\WaterConnection;
use Carbon\CarbonInterface;

class TariffService
{
    /** Tarifa em vigor para o tipo de ligação, na data indicada. */
    public function forConnection(WaterConnection $connection, ?CarbonInterface $date = null): ?Tariff
    {
        $date = ($date ?? now())->toDateString();

        return Tariff::with('rules')
            ->where('tariff_type', $connection->connection_type)
            ->where('status', 'activa')
            ->whereDate('effective_date', '<=', $date)
            ->where(fn ($q) => $q->whereNull('expiry_date')->orWhereDate('expiry_date', '>=', $date))
            ->orderByDesc('effective_date')
            ->orderByDesc('id')
            ->first();
    }

    /**
     * Calcula o valor de um consumo segundo uma tarifa.
     *
     * @return array{consumption_value: float, fixed_fee: float, service_fee: float, lines: array<int, array<string, mixed>>}
     */
    public function calculate(Tariff $tariff, float $consumption): array
    {
        // Consumo mínimo facturado: quem consome menos paga como se tivesse consumido o mínimo.
        $recorded    = max(0.0, $consumption);
        $minimum     = max(0.0, (float) ($tariff->min_billable ?? 0));
        $consumption = max($recorded, $minimum);
        $minApplied  = $consumption > $recorded;
        $rules       = $tariff->rules->sortBy('min_consumption')->values();
        $lines       = [];
        $total       = 0.0;

        if ($tariff->mode === 'unica') {
            $rule = $this->bandFor($rules, $consumption);

            if ($rule && $consumption > 0) {
                $amount  = round($consumption * (float) $rule->price_per_m3, 2);
                $total  += $amount;
                $lines[] = $this->line('consumo', $this->bandLabel($rule), $consumption, (float) $rule->price_per_m3, $amount);
            }
        } else {
            foreach ($rules as $rule) {
                $min = (float) $rule->min_consumption;
                $max = $rule->max_consumption === null ? INF : (float) $rule->max_consumption;
                $qty = min($consumption, $max) - $min;

                if ($qty <= 0) {
                    continue;
                }

                $amount  = round($qty * (float) $rule->price_per_m3, 2);
                $total  += $amount;
                $lines[] = $this->line('consumo', $this->bandLabel($rule), round($qty, 3), (float) $rule->price_per_m3, $amount);
            }
        }

        if ($minApplied && $lines) {
            $fmt = fn ($v) => rtrim(rtrim(number_format((float) $v, 3, ',', ''), '0'), ',');

            $lines[0]['description'] = 'Consumo mínimo (' . $fmt($minimum) . ' m³; registado ' . $fmt($recorded) . ' m³) · ' . $lines[0]['description'];
        }

        $fixed   = round((float) $tariff->fixed_fee, 2);
        $service = round((float) $tariff->service_fee, 2);

        if ($fixed > 0) {
            $lines[] = $this->line('taxa_fixa', 'Tarifa fixa mensal', 1, $fixed, $fixed);
        }
        if ($service > 0) {
            $lines[] = $this->line('taxa', 'Taxa de serviço', 1, $service, $service);
        }

        return [
            'billed_consumption' => $consumption,
            'consumption_value' => round($total, 2),
            'fixed_fee'         => $fixed,
            'service_fee'       => $service,
            'lines'             => $lines,
        ];
    }

    /** Faixa em que o consumo cai: (min, max], sendo que a primeira inclui o zero. */
    private function bandFor($rules, float $consumption)
    {
        foreach ($rules as $rule) {
            $min = (float) $rule->min_consumption;
            $max = $rule->max_consumption === null ? INF : (float) $rule->max_consumption;

            if ($consumption <= $max && ($consumption > $min || $min == 0.0)) {
                return $rule;
            }
        }

        return $rules->last();
    }

    private function bandLabel($rule): string
    {
        $fmt = fn ($v) => rtrim(rtrim(number_format((float) $v, 3, ',', ''), '0'), ',');
        $min = $fmt($rule->min_consumption);

        if ($rule->max_consumption === null) {
            return 'Consumo acima de ' . $min . ' m³';
        }

        return 'Consumo de ' . $min . ' a ' . $fmt($rule->max_consumption) . ' m³';
    }

    private function line(string $type, string $description, float $qty, float $unit, float $amount): array
    {
        return [
            'type'        => $type,
            'description' => $description,
            'quantity'    => $qty,
            'unit_price'  => $unit,
            'amount'      => $amount,
        ];
    }
}
