<?php

namespace App\Console\Commands;

use App\Services\Attendance\AttendanceService;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;

class CloseStaleAttendance extends Command
{
    protected $signature = 'hr:close-stale-attendance
        {--date= : Close records opened before this day (Y-m-d), defaults to today}';

    protected $description = 'Flag attendance records left open without a check-out as incomplete';

    public function handle(AttendanceService $attendance): int
    {
        $date = $this->option('date');
        $closed = $attendance->closeStaleRecords($date !== null ? Carbon::parse($date) : null);

        $this->info("{$closed} stale attendance record(s) closed.");

        return self::SUCCESS;
    }
}
