<?php

namespace App\Services;

use App\Models\Meter;
use App\Models\MeterReading;
use App\Models\Setting;
use App\Models\User;
use App\Models\WaterConnection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ReadingService
{
    /** Leitura anterior: a última válida do contador ou, se não houver, a leitura inicial. */
    public function previousReading(Meter $meter): float
    {
        $last = MeterReading::where('meter_id', $meter->id)
            ->where('status', 'valida')
            ->orderByDesc('reading_date')
            ->orderByDesc('id')
            ->first();

        return $last ? (float) $last->current_reading : (float) $meter->initial_reading;
    }

    /** Média de consumo das últimas leituras válidas (para alertas e estimativas). */
    public function averageConsumption(Meter $meter): float
    {
        $n = max(1, (int) Setting::get('reading.estimate_months', 3));

        $values = MeterReading::where('meter_id', $meter->id)
            ->where('status', 'valida')
            ->where('reading_type', 'real')
            ->orderByDesc('reading_date')
            ->orderByDesc('id')
            ->limit($n)
            ->pluck('consumption');

        return $values->isEmpty() ? 0.0 : round((float) $values->avg(), 3);
    }

    public function duplicateExists(int $meterId, string $period): bool
    {
        return MeterReading::where('meter_id', $meterId)
            ->where('billing_period', $period)
            ->where('status', 'valida')
            ->exists();
    }

    /**
     * Regista uma leitura aplicando todas as regras de negócio.
     *
     * @param  array<string, mixed>  $in
     */
    public function record(array $in, User $reader, bool $canAuthorize, ?UploadedFile $photo = null): MeterReading
    {
        return DB::transaction(function () use ($in, $reader, $canAuthorize, $photo) {
            $connection = WaterConnection::lockForUpdate()->findOrFail($in['connection_id']);
            $meter      = $connection->activeMeter;

            if (! $meter) {
                throw ValidationException::withMessages(['connection_id' => 'Esta ligação não tem contador instalado.']);
            }

            $period = $in['billing_period'];
            $date   = \Carbon\Carbon::parse($in['reading_date']);

            if ($period > now()->format('Y-m')) {
                throw ValidationException::withMessages(['billing_period' => 'O período de facturação não pode ser futuro.']);
            }

            if ($meter->installation_date && $date->lt($meter->installation_date)) {
                throw ValidationException::withMessages(['reading_date' => 'A data da leitura é anterior à instalação do contador (' . $meter->installation_date->format('d/m/Y') . ').']);
            }

            if ($this->duplicateExists($meter->id, $period)) {
                throw ValidationException::withMessages(['billing_period' => 'Já existe uma leitura válida deste contador para o período ' . $period . '.']);
            }

            $previous    = $this->previousReading($meter);
            $average     = $this->averageConsumption($meter);
            $type        = $in['reading_type'];
            $resetReason = null;
            $reasons     = [];

            if ($type === 'estimada') {
                $consumption = isset($in['estimated_consumption']) && $in['estimated_consumption'] !== ''
                    ? (float) $in['estimated_consumption']
                    : $average;
                $current = $previous + $consumption;
            } else {
                $current = (float) $in['current_reading'];

                if ($current < $previous) {
                    if (empty($in['authorize_reset']) || ! $canAuthorize) {
                        throw ValidationException::withMessages([
                            'current_reading' => 'A leitura actual (' . $this->fmt($current) . ') é inferior à anterior (' . $this->fmt($previous) . '). '
                                . 'Se o contador foi reiniciado, peça a um responsável com autorização para registar a excepção.',
                        ]);
                    }

                    if (empty($in['reset_reason']) || ! isset($in['manual_consumption']) || $in['manual_consumption'] === '') {
                        throw ValidationException::withMessages([
                            'reset_reason' => 'Para autorizar uma leitura inferior à anterior, indique o motivo e o consumo apurado.',
                        ]);
                    }

                    $consumption = (float) $in['manual_consumption'];
                    $resetReason = $in['reset_reason'];
                    $reasons[]   = 'Leitura autorizada abaixo da anterior: ' . $resetReason;
                } else {
                    $consumption = $current - $previous;
                }
            }

            $consumption = round($consumption, 3);
            $factor      = (float) Setting::get('reading.abnormal_factor', 2.5);

            if ($average > 0 && $consumption > $average * $factor) {
                $reasons[] = 'Consumo de ' . $this->fmt($consumption) . ' m³, mais de ' . $this->fmt($factor) . ' vezes a média (' . $this->fmt($average) . ' m³).';
            } elseif ($average > 0 && $consumption == 0.0 && $type === 'real') {
                $reasons[] = 'Consumo zero com média habitual de ' . $this->fmt($average) . ' m³.';
            }

            $reading = new MeterReading([
                'meter_id'         => $meter->id,
                'connection_id'    => $connection->id,
                'billing_period'   => $period,
                'previous_reading' => $previous,
                'current_reading'  => round($current, 3),
                'consumption'      => $consumption,
                'reading_date'     => $date->toDateString(),
                'reading_type'     => $type,
                'reader_id'        => $reader->id,
                'notes'            => $in['notes'] ?? null,
                'is_abnormal'      => $reasons !== [],
                'abnormal_reason'  => $reasons ? implode(' ', $reasons) : null,
                'reset_reason'     => $resetReason,
                'status'           => 'valida',
            ]);

            if ($photo) {
                $reading->photo_path = $photo->store('readings', 'public');
            }

            $reading->save();

            AuditService::log('leitura.registada', $reading, [], $reading->only([
                'meter_id', 'billing_period', 'previous_reading', 'current_reading', 'consumption', 'reading_type', 'is_abnormal',
            ]));

            return $reading;
        });
    }

    private function fmt(float $v): string
    {
        return number_format($v, 3, ',', ' ');
    }
}
