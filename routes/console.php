<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Na hostingu musí cron každou minutu spouštět `php artisan schedule:run`.
Schedule::command('beemon:check-devices')->hourly()->withoutOverlapping();
Schedule::command('beemon:check-weight-drops')->everyFifteenMinutes()->withoutOverlapping();
