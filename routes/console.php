<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Absences are flagged once the punch-in window closes, so dashboards and reports stay accurate.
Schedule::command('hr:mark-absences')->everyFiveMinutes()->withoutOverlapping();

// End-of-day sweep: every active employee gets a record for the day even if the
// five-minute pass was missed (deploys, restarts, late night shifts).
Schedule::command('hr:mark-absences --final')->dailyAt('23:50')->withoutOverlapping();
