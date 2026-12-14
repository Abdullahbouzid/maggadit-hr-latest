<?php

namespace Database\Seeders;

use App\DTOs\GeoPoint;
use App\Models\AttendanceRecord;
use App\Models\Employee;
use App\Services\Attendance\AttendanceService;
use App\Services\Schedule\WorkScheduleResolver;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class AttendanceDemoSeeder extends Seeder
{
    public function run(): void
    {
        $service = app(AttendanceService::class);
        $resolver = app(WorkScheduleResolver::class);

        mt_srand(42);

        $today = Carbon::today();

        Employee::query()->with('workLocation')->get()->each(function (Employee $employee) use ($service, $resolver, $today): void {
            $location = $employee->workLocation;

            if ($location === null) {
                return;
            }

            $point = new GeoPoint(
                latitude: (float) $location->latitude + 0.0002,
                longitude: (float) $location->longitude + 0.0002,
                accuracy: 12.5,
                device: 'Seeder Device',
                ip: '127.0.0.1',
            );

            foreach (range(6, 0) as $offset) {
                $date = $today->copy()->subDays($offset);

                $rule = $resolver->for($employee, $date);

                if (! $rule->isWorkingDay) {
                    continue;
                }

                $alreadyLogged = AttendanceRecord::query()
                    ->where('employee_id', $employee->id)
                    ->whereDate('work_date', $date)
                    ->exists();

                if ($alreadyLogged) {
                    continue;
                }

                $checkIn = $rule->start->copy()->addMinutes(mt_rand(0, 28));
                $checkOut = $rule->end->copy()->addMinutes(mt_rand(0, 150));

                Carbon::setTestNow($checkIn);
                $service->checkIn($employee, $point);

                Carbon::setTestNow($checkOut);
                $service->checkOut($employee, $point);
            }
        });

        Carbon::setTestNow();
    }
}
