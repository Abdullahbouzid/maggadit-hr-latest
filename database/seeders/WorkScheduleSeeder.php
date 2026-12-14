<?php

namespace Database\Seeders;

use App\Models\Employee;
use App\Models\EmployeeScheduleAssignment;
use App\Models\WorkSchedule;
use App\Models\WorkShift;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class WorkScheduleSeeder extends Seeder
{
    public function run(): void
    {
        $this->backfillDays();

        $morning = $this->schedule([
            'code' => 'MOR',
            'name' => 'دوام إداري صباحي',
            'name_en' => 'Morning Shift',
            'type' => 'fixed',
            'daily_hours' => 8,
            'start_time' => '08:00:00',
            'end_time' => '16:00:00',
            'grace_minutes' => 15,
            'break_minutes' => 60,
            'punch_in_from' => '06:30:00',
            'punch_in_to' => '09:30:00',
            'punch_out_from' => '15:30:00',
            'punch_out_to' => '20:00:00',
            'early_leave_grace_minutes' => 10,
            'overtime_minimum_minutes' => 30,
            'is_default' => true,
        ], [0, 1, 2, 3, 4], ['08:00', '16:00']);

        WorkSchedule::query()->whereKeyNot($morning->id)->update(['is_default' => false]);

        $evening = $this->schedule([
            'code' => 'EVE',
            'name' => 'وردية مسائية',
            'name_en' => 'Evening Shift',
            'type' => 'shift',
            'daily_hours' => 8,
            'start_time' => '16:00:00',
            'end_time' => '00:00:00',
            'grace_minutes' => 15,
            'break_minutes' => 45,
            'punch_in_from' => '14:30:00',
            'punch_in_to' => '17:30:00',
            'punch_out_from' => '23:00:00',
            'punch_out_to' => '02:00:00',
            'early_leave_grace_minutes' => 10,
            'overtime_minimum_minutes' => 30,
        ], [0, 1, 2, 3, 4], ['16:00', '00:00']);

        $alternating = $this->schedule([
            'code' => 'ALT',
            'name' => 'دوام متغيّر (صباحي/مسائي)',
            'name_en' => 'Alternating Shift',
            'type' => 'flexible',
            'daily_hours' => 8,
            'start_time' => '08:00:00',
            'end_time' => '16:00:00',
            'grace_minutes' => 10,
            'break_minutes' => 45,
            'punch_in_from' => '06:30:00',
            'punch_in_to' => '17:30:00',
            'punch_out_from' => '15:30:00',
            'punch_out_to' => '02:00:00',
            'early_leave_grace_minutes' => 10,
            'overtime_minimum_minutes' => 30,
            'notes' => 'أيام الأحد/الثلاثاء/الخميس صباحي، والاثنين/الأربعاء مسائي.',
        ], [0, 1, 2, 3, 4], ['08:00', '16:00'], [
            1 => ['16:00', '00:00'],
            3 => ['16:00', '00:00'],
        ]);

        WorkShift::query()->updateOrCreate(
            ['work_schedule_id' => $alternating->id, 'name' => 'صباحي'],
            ['start_time' => '08:00:00', 'end_time' => '16:00:00', 'crosses_midnight' => false, 'is_active' => true],
        );

        WorkShift::query()->updateOrCreate(
            ['work_schedule_id' => $alternating->id, 'name' => 'مسائي'],
            ['start_time' => '16:00:00', 'end_time' => '00:00:00', 'crosses_midnight' => true, 'is_active' => true],
        );

        WorkShift::query()->updateOrCreate(
            ['work_schedule_id' => $alternating->id, 'name' => 'ليلي'],
            ['start_time' => '00:00:00', 'end_time' => '08:00:00', 'crosses_midnight' => false, 'is_active' => true],
        );

        $this->assign($morning, [1, 2, 3, 4, 5, 6]);
        $this->assign($evening, [7, 8, 9]);
        $this->assign($alternating, [10, 11, 12]);
    }

    /**
     * Give legacy schedules (created before per-day rules existed) a full week of rules.
     */
    private function backfillDays(): void
    {
        WorkSchedule::query()->doesntHave('days')->get()->each(function (WorkSchedule $schedule): void {
            $weekdays = (array) ($schedule->work_days ?? [0, 1, 2, 3, 4]);

            foreach (range(0, 6) as $weekday) {
                $isWorking = in_array($weekday, $weekdays, true);

                $schedule->days()->updateOrCreate(['weekday' => $weekday], [
                    'is_working_day' => $isWorking,
                    'start_time' => $isWorking ? $schedule->start_time : null,
                    'end_time' => $isWorking ? $schedule->end_time : null,
                    'grace_minutes' => $isWorking ? $schedule->grace_minutes : null,
                    'break_minutes' => $isWorking ? $schedule->break_minutes : null,
                ]);
            }
        });
    }

    /**
     * @param  array<int, int>  $weekdays
     * @param  array{0: string, 1: string}  $times
     * @param  array<int, array{0: string, 1: string}>  $overrides
     */
    private function schedule(array $attributes, array $weekdays, array $times, array $overrides = []): WorkSchedule
    {
        $schedule = WorkSchedule::query()->updateOrCreate(
            ['code' => $attributes['code']],
            $attributes + ['work_days' => $weekdays, 'is_active' => true],
        );

        foreach (range(0, 6) as $weekday) {
            $isWorking = in_array($weekday, $weekdays, true);
            [$start, $end] = $overrides[$weekday] ?? $times;

            $schedule->days()->updateOrCreate(['weekday' => $weekday], [
                'is_working_day' => $isWorking,
                'start_time' => $isWorking ? $start : null,
                'end_time' => $isWorking ? $end : null,
                'grace_minutes' => $isWorking ? $schedule->grace_minutes : null,
                'break_minutes' => $isWorking ? $schedule->break_minutes : null,
                'crosses_midnight' => $isWorking && $end <= $start,
                'punch_in_from' => $isWorking ? $attributes['punch_in_from'] : null,
                'punch_in_to' => $isWorking ? $attributes['punch_in_to'] : null,
                'punch_out_from' => $isWorking ? $attributes['punch_out_from'] : null,
                'punch_out_to' => $isWorking ? $attributes['punch_out_to'] : null,
            ]);
        }

        return $schedule;
    }

    /**
     * @param  array<int, int>  $employeeNumbers
     */
    private function assign(WorkSchedule $schedule, array $employeeNumbers): void
    {
        $employees = Employee::query()
            ->whereIn('employee_number', array_map(fn (int $n): string => 'MGD-'.str_pad((string) $n, 4, '0', STR_PAD_LEFT), $employeeNumbers))
            ->get();

        foreach ($employees as $employee) {
            EmployeeScheduleAssignment::query()->updateOrCreate(
                [
                    'employee_id' => $employee->id,
                    'work_schedule_id' => $schedule->id,
                    'effective_from' => Carbon::now()->subMonth()->toDateString(),
                ],
                ['reason' => 'إسناد تجريبي', 'effective_to' => null],
            );

            $employee->update(['work_schedule_id' => $schedule->id]);
        }
    }
}
