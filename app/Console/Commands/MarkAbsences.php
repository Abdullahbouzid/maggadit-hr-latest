<?php

namespace App\Console\Commands;

use App\Services\Attendance\AttendanceService;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;

class MarkAbsences extends Command
{
    protected $signature = 'hr:mark-absences {--date= : Day to process (Y-m-d), defaults to today}';

    protected $description = 'Record absences for employees who missed the punch-in window';

    public function handle(AttendanceService $attendance): int
    {
        $date = $this->option('date');
        $created = $date !== null
            ? $attendance->markAbsences(Carbon::parse($date))
            : $attendance->markTodaysAbsences();

        $this->info("{$created} absence record(s) created.");

        return self::SUCCESS;
    }
}
