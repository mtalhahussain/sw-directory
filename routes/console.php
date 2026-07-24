<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// ── Shared-hosting cron: runs every 5 minutes, picks up any pending import ──
// Set up ONE cron job on your host pointing to:  php artisan schedule:run
Schedule::command('import:process')->everyFiveMinutes()->withoutOverlapping();
Schedule::command('companies:geocode')->daily()->withoutOverlapping();
