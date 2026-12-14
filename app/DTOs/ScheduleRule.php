<?php

namespace App\DTOs;

use App\Models\WorkSchedule;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

/**
 * Resolved working rule for one employee on one date.
 */
final readonly class ScheduleRule
{
    public function __construct(
        public ?WorkSchedule $schedule,
        public bool $isWorkingDay,
        public Carbon $start,
        public Carbon $end,
        public int $graceMinutes,
        public int $breakMinutes,
        public int $dailyMinutes,
        public int $earlyLeaveGraceMinutes,
        public int $overtimeMinimumMinutes,
        public ?Carbon $punchInFrom,
        public ?Carbon $punchInTo,
        public ?Carbon $punchOutFrom,
        public ?Carbon $punchOutTo,
    ) {}

    public function allowedCheckInUntil(): Carbon
    {
        return $this->start->copy()->addMinutes($this->graceMinutes);
    }

    public function isWithinPunchInWindow(CarbonInterface $at): bool
    {
        if ($this->punchInFrom !== null && $at->lessThan($this->punchInFrom)) {
            return false;
        }

        return $this->punchInTo === null || $at->lessThanOrEqualTo($this->punchInTo);
    }

    public function isWithinPunchOutWindow(CarbonInterface $at): bool
    {
        if ($this->punchOutFrom !== null && $at->lessThan($this->punchOutFrom)) {
            return false;
        }

        return $this->punchOutTo === null || $at->lessThanOrEqualTo($this->punchOutTo);
    }
}
