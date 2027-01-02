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

// Records still open after midnight mean the employee forgot to punch out; closing them
// keeps the "missing check-out" list honest and keeps yesterday's punch out of today's way.
Schedule::command('hr:close-stale-attendance')->dailyAt('00:10')->withoutOverlapping();

// Monthly leave accrual (1/12 per month) and automatic year-end carry-over.
// Idempotent: period keys prevent double credits if it runs more than once.
Schedule::command('hr:accrue-leave')->dailyAt('00:20')->withoutOverlapping();
