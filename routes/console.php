<?php

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(\Illuminate\Foundation\Inspiring::quote());
})->purpose('Display an inspiring quote');

// Check late shipments every day at 8:00 AM
Schedule::command('shipments:check-late')->dailyAt('08:00');

// Send weekly report every Monday at 9:00 AM
Schedule::command('report:weekly')->weeklyOn(1, '09:00');
