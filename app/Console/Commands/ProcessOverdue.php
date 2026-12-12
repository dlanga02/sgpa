<?php

namespace App\Console\Commands;

use App\Services\DebtService;
use Illuminate\Console\Command;

class ProcessOverdue extends Command
{
    protected $signature = 'sgpa:process-overdue';

    protected $description = 'Marca as facturas vencidas e aplica as multas por atraso';

    public function handle(DebtService $debts): int
    {
        $r = $debts->processOverdue();

        $this->info("Facturas marcadas como vencidas: {$r['marked']}");
        $this->info("Multas criadas: {$r['penalties']} (total {$r['total']} MT)");

        return self::SUCCESS;
    }
}
