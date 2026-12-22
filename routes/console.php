<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Absences are flagged once the punch-in window closes, so dashboards and reports stay accurate.
Schedule::command('hr:mark-absences')->everyFiveMinutes()->withoutOverlapping();
