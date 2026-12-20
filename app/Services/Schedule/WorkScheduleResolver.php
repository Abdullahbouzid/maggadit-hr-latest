<?php

namespace App\Services\Schedule;

use App\DTOs\ScheduleRule;
use App\Models\Employee;
use App\Models\WorkSchedule;
use App\Models\WorkScheduleDay;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

class WorkScheduleResolver
{
    /**
     * Resolve the working rule that applies to an employee on a given date.
     *
     * Priority: dated assignment → employee's current schedule → system default.
     */
    public function for(Employee $employee, CarbonInterface $date): ScheduleRule
    {
        $schedule = $this->scheduleFor($employee, $date);
        $weekday = (int) Carbon::parse($date->toDateString())->dayOfWeek;

        $day = $schedule?->days->firstWhere('weekday', $weekday);

        $startTime = $day?->start_time ?? $schedule?->start_time ?? $employee->start_time ?? '08:00:00';
        $endTime = $day?->end_time ?? $schedule?->end_time ?? $employee->end_time ?? '16:00:00';

        $start = Carbon::parse($date->toDateString().' '.$startTime);
        $end = Carbon::parse($date->toDateString().' '.$endTime);

        if ($end->lessThanOrEqualTo($start)) {
            $end->addDay();
        }

        $punchInFrom = $this->moment($date, $day?->punch_in_from ?? $schedule?->punch_in_from);
        $punchInTo = $this->moment($date, $day?->punch_in_to ?? $schedule?->punch_in_to);
        $punchOutFrom = $this->moment($date, $day?->punch_out_from ?? $schedule?->punch_out_from);
        $punchOutTo = $this->moment($date, $day?->punch_out_to ?? $schedule?->punch_out_to);

        if ($punchInTo !== null && $punchInFrom !== null && $punchInTo->lessThan($punchInFrom)) {
            $punchInTo->addDay();
        }

        if ($punchOutTo !== null && $punchOutFrom !== null && $punchOutTo->lessThan($punchOutFrom)) {
            $punchOutTo->addDay();
        }

        if ($punchOutTo !== null && $punchOutFrom === null && $punchOutTo->lessThan($end)) {
            $punchOutTo->addDay();
        }

        return new ScheduleRule(
            schedule: $schedule,
            isWorkingDay: $day === null || $day->is_working_day,
            start: $start,
            end: $end,
            graceMinutes: (int) ($day?->grace_minutes ?? $schedule?->grace_minutes ?? $employee->grace_minutes ?? 0),
            breakMinutes: (int) ($day?->break_minutes ?? $schedule?->break_minutes ?? 0),
            dailyMinutes: (int) round(((float) ($schedule?->daily_hours ?? $employee->daily_hours ?? 8)) * 60),
            earlyLeaveGraceMinutes: (int) ($schedule?->early_leave_grace_minutes ?? 0),
            overtimeMinimumMinutes: (int) ($schedule?->overtime_minimum_minutes ?? config('hr.attendance.overtime_minimum_minutes', 30)),
            punchInFrom: $punchInFrom,
            punchInTo: $punchInTo,
            punchOutFrom: $punchOutFrom,
            punchOutTo: $punchOutTo,
        );
    }

    public function scheduleFor(Employee $employee, CarbonInterface $date): ?WorkSchedule
    {
        $assignment = $employee->scheduleAssignments()
            ->with('schedule.days')
            ->whereDate('effective_from', '<=', $date->toDateString())
            ->where(function ($query) use ($date): void {
                $query->whereNull('effective_to')
                    ->orWhereDate('effective_to', '>=', $date->toDateString());
            })
            ->orderByDesc('effective_from')
            ->first();

        $schedule = $assignment?->schedule
            ?? $employee->workSchedule()->with('days')->first()
            ?? WorkSchedule::default()?->load('days');

        return $schedule;
    }

    /**
     * @return array<int, WorkScheduleDay>
     */
    public function weekDays(WorkSchedule $schedule): array
    {
        $days = $schedule->days->keyBy('weekday');

        return collect(range(0, 6))
            ->map(fn (int $weekday) => $days->get($weekday) ?? new WorkScheduleDay([
                'work_schedule_id' => $schedule->id,
                'weekday' => $weekday,
                'is_working_day' => in_array($weekday, (array) ($schedule->work_days ?? config('hr.attendance.default_work_days', [0, 1, 2, 3, 4])), true),
                'start_time' => $schedule->start_time,
                'end_time' => $schedule->end_time,
                'grace_minutes' => $schedule->grace_minutes,
                'break_minutes' => $schedule->break_minutes,
            ]))
            ->all();
    }

    private function moment(CarbonInterface $date, mixed $time): ?Carbon
    {
        if ($time === null || $time === '') {
            return null;
        }

        return Carbon::parse($date->toDateString().' '.$time);
    }
}
