<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\EmployeeLeaveBalance;
use App\Models\LeaveType;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class LeaveBalanceIndexTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow(Carbon::parse('2026-03-01 09:00:00'));
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    public function test_the_index_lists_each_employee_once_with_a_totalled_balance(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('super_admin');

        $annual = LeaveType::query()->create(['code' => 'annual', 'name_ar' => 'إجازة سنوية', 'annual_days' => 20]);
        $sick = LeaveType::query()->create(['code' => 'sick', 'name_ar' => 'إجازة مرضية', 'annual_days' => 10]);

        $employee = Employee::query()->create([
            'employee_number' => 'EMP-0300',
            'full_name_ar' => 'موظف الأرصدة',
            'hire_date' => '2025-01-01',
            'daily_hours' => 8,
        ]);

        foreach ([[$annual, 2400], [$sick, 1200]] as [$type, $minutes]) {
            EmployeeLeaveBalance::query()->create([
                'employee_id' => $employee->id,
                'leave_type_id' => $type->id,
                'year' => 2026,
                'entitled_minutes' => $minutes,
                'balance_minutes' => $minutes,
                'used_minutes' => 0,
                'carried_minutes' => 0,
            ]);
        }

        $response = $this->actingAs($admin)->get(route('admin.leave-balances.index'));

        $response->assertOk();
        $response->assertViewHas('balances', function ($balances) use ($employee): bool {
            return $balances->total() === 1
                && (int) $balances->first()->employee_id === $employee->id
                && (int) $balances->first()->types_count === 2
                && (int) $balances->first()->balance_minutes === 3600;
        });
    }
}
