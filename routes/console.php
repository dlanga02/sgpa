<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Todos os dias à 01:00: facturas vencidas e multas por atraso.
Schedule::command('sgpa:process-overdue')->dailyAt('01:00');
