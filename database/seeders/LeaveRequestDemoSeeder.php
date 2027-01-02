<?php

namespace Database\Seeders;

use App\Enums\LeaveUnit;
use App\Models\Employee;
use App\Models\LeaveRequest;
use App\Models\LeaveType;
use App\Services\Leave\LeaveRequestService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class LeaveRequestDemoSeeder extends Seeder
{
    public function run(): void
    {
        if (LeaveRequest::query()->where('status', 'pending')->exists()) {
            return;
        }

        $service = app(LeaveRequestService::class);
        $types = LeaveType::query()->orderBy('sort_order')->get();
        // Skip the four manager accounts so the demo requests exercise the
        // manager → HR chain with employees that have a direct manager.
        $employees = Employee::query()->orderBy('employee_number')->skip(4)->limit(4)->get();

        $plans = [
            ['offset' => 20, 'days' => 5, 'type' => 0],
            ['offset' => 30, 'days' => 2, 'type' => 1],
            ['offset' => 40, 'days' => 1, 'type' => 2],
            ['offset' => 50, 'days' => 3, 'type' => 0],
        ];

        foreach ($plans as $index => $plan) {
            $employee = $employees[$index % $employees->count()] ?? null;
            $type = $types[$plan['type']] ?? null;

            if ($employee === null || $type === null) {
                continue;
            }

            $start = Carbon::today()->addDays($plan['offset']);
            $end = $start->copy()->addDays($plan['days'] - 1);

            try {
                $service->submit($employee, [
                    'leave_type_id' => $type->id,
                    'start_date' => $start->toDateString(),
                    'end_date' => $end->toDateString(),
                    'unit' => LeaveUnit::Days->value,
                    'reason' => 'طلب إجازة تجريبي للمعاينة',
                ]);
            } catch (\Throwable $e) {
                report($e);
            }
        }
    }
}
