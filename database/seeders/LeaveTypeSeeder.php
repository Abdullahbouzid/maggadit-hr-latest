<?php

namespace Database\Seeders;

use App\Models\Employee;
use App\Models\LeaveType;
use App\Services\Leave\LeaveBalanceService;
use Illuminate\Database\Seeder;

class LeaveTypeSeeder extends Seeder
{
    public function run(): void
    {
        $types = [
            ['code' => 'annual', 'name_ar' => 'إجازة سنوية', 'name_en' => 'Annual Leave', 'annual_days' => 30, 'carry_over' => true, 'max_carry_over_days' => 10, 'sort_order' => 1],
            ['code' => 'sick', 'name_ar' => 'إجازة مرضية', 'name_en' => 'Sick Leave', 'annual_days' => 15, 'sort_order' => 2],
            ['code' => 'emergency', 'name_ar' => 'إجازة طارئة', 'name_en' => 'Emergency Leave', 'annual_days' => 5, 'sort_order' => 3],
            ['code' => 'unpaid', 'name_ar' => 'إجازة بدون مرتب', 'name_en' => 'Unpaid Leave', 'annual_days' => 0, 'deducts_balance' => false, 'is_paid' => false, 'sort_order' => 4],
            ['code' => 'special', 'name_ar' => 'إجازة خاصة', 'name_en' => 'Special Leave', 'annual_days' => 3, 'sort_order' => 5],
            ['code' => 'hajj', 'name_ar' => 'إجازة حج', 'name_en' => 'Hajj Leave', 'annual_days' => 0, 'deducts_balance' => false, 'sort_order' => 6],
        ];

        foreach ($types as $type) {
            LeaveType::query()->updateOrCreate(['code' => $type['code']], $type);
        }

        $balances = app(LeaveBalanceService::class);
        $year = (int) now()->year;

        Employee::query()->with('workSchedule')->chunk(50, function ($employees) use ($balances, $year): void {
            foreach ($employees as $employee) {
                foreach (LeaveType::query()->active()->get() as $type) {
                    $balances->ensureBalance($employee, $type, $year);
                }
            }
        });
    }
}
