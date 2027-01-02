<?php

namespace Tests\Feature;

use App\Enums\LeaveAccrualMode;
use App\Enums\LeaveRequestStatus;
use App\Enums\LeaveTransactionType;
use App\Enums\LeaveUnit;
use App\Models\Employee;
use App\Models\EmployeeLeaveBalance;
use App\Models\LeaveRequest;
use App\Models\LeaveType;
use App\Models\User;
use App\Services\Leave\LeaveBalanceService;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class LeaveAccrualTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function employee(string $hireDate = '2025-01-01', string $number = 'ACC-0001'): Employee
    {
        return Employee::query()->create([
            'employee_number' => $number,
            'full_name_ar' => 'موظف الاختبار',
            'hire_date' => $hireDate,
            'daily_hours' => 8,
            'status' => 'active',
        ]);
    }

    private function type(array $attributes = []): LeaveType
    {
        return LeaveType::query()->create([
            'code' => 'accrual-test',
            'name_ar' => 'إجازة اختبار',
            'annual_days' => 24,
            'accrual_mode' => LeaveAccrualMode::Monthly,
            'deducts_balance' => true,
            'requires_approval' => true,
            'is_active' => true,
            ...$attributes,
        ]);
    }

    public function test_monthly_accrual_credits_one_twelfth_for_each_elapsed_month(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-03-15 09:00:00'));

        $employee = $this->employee('2025-01-01');
        $type = $this->type(['annual_days' => 24]);
        $service = app(LeaveBalanceService::class);

        $balance = $service->ensureBalance($employee, $type, 2026);

        // 24 days / 12 = 2 days per month; Jan, Feb and Mar are due.
        $this->assertSame(6 * 8 * 60, $balance->balance_minutes);
        $this->assertSame(3, DB::table('leave_balance_transactions')->where('type', 'accrual')->count());
        $this->assertDatabaseHas('leave_balance_transactions', [
            'employee_id' => $employee->id,
            'type' => 'accrual',
            'period_key' => 'accrual-2026-03',
        ]);

        // Same month again: idempotent.
        $again = $service->ensureBalance($employee, $type, 2026);
        $this->assertSame(6 * 8 * 60, $again->balance_minutes);
        $this->assertSame(3, DB::table('leave_balance_transactions')->where('type', 'accrual')->count());

        // Next month adds exactly one more share.
        Carbon::setTestNow(Carbon::parse('2026-04-02 09:00:00'));
        $april = $service->ensureBalance($employee, $type, 2026);
        $this->assertSame(8 * 8 * 60, $april->balance_minutes);
        $this->assertSame(4, DB::table('leave_balance_transactions')->where('type', 'accrual')->count());
    }

    public function test_monthly_accrual_starts_from_the_hire_month(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-04-05 09:00:00'));

        $employee = $this->employee('2026-02-10');
        $type = $this->type(['annual_days' => 24]);

        $balance = app(LeaveBalanceService::class)->ensureBalance($employee, $type, 2026);

        // Feb, Mar and Apr.
        $this->assertSame(3 * 2 * 8 * 60, $balance->balance_minutes);
        $this->assertDatabaseMissing('leave_balance_transactions', ['period_key' => 'accrual-2026-01']);
    }

    public function test_monthly_accrual_skips_months_before_hire_date(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-03-15 09:00:00'));

        $employee = $this->employee('2026-09-01');
        $type = $this->type(['annual_days' => 24]);

        $balance = app(LeaveBalanceService::class)->ensureBalance($employee, $type, 2026);

        $this->assertSame(0, $balance->balance_minutes);
    }

    public function test_yearly_grant_credits_full_entitlement_once_with_ledger_entry(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-03-15 09:00:00'));

        $employee = $this->employee('2025-01-01');
        $type = $this->type(['annual_days' => 20, 'accrual_mode' => LeaveAccrualMode::Yearly]);
        $service = app(LeaveBalanceService::class);

        $balance = $service->ensureBalance($employee, $type, 2026);

        $this->assertSame(20 * 8 * 60, $balance->balance_minutes);
        $this->assertDatabaseHas('leave_balance_transactions', [
            'employee_id' => $employee->id,
            'type' => 'accrual',
            'period_key' => 'grant-2026',
            'minutes' => 20 * 8 * 60,
        ]);

        $service->ensureBalance($employee, $type, 2026);
        $this->assertSame(1, DB::table('leave_balance_transactions')->where('type', 'accrual')->count());
    }

    public function test_year_end_carry_over_caps_at_max_and_is_idempotent(): void
    {
        $employee = $this->employee('2025-01-01');
        $type = $this->type([
            'annual_days' => 20,
            'accrual_mode' => LeaveAccrualMode::Yearly,
            'carry_over' => true,
            'max_carry_over_days' => 5,
        ]);
        $service = app(LeaveBalanceService::class);

        Carbon::setTestNow(Carbon::parse('2026-06-01 09:00:00'));
        $service->ensureBalance($employee, $type, 2026);
        // Spend 12 of the 20 days, leaving 8 to carry over.
        $service->charge($employee, $type, LeaveTransactionType::Deduct, 12, LeaveUnit::Days, 'إجازة صيف');

        Carbon::setTestNow(Carbon::parse('2027-01-05 09:00:00'));
        $next = $service->ensureBalance($employee, $type, 2027);

        // New year 20 days + capped carry-over of 5 days.
        $this->assertSame((20 + 5) * 8 * 60, $next->balance_minutes);
        $this->assertSame(5 * 8 * 60, $next->carried_minutes);
        $this->assertDatabaseHas('leave_balance_transactions', [
            'employee_id' => $employee->id,
            'type' => 'carry_over',
            'period_key' => 'carryover-2026-2027',
            'minutes' => 5 * 8 * 60,
            'balance_before_minutes' => 20 * 8 * 60,
            'balance_after_minutes' => 25 * 8 * 60,
        ]);

        // Running again must not double the carried days.
        $again = $service->ensureBalance($employee, $type, 2027);
        $this->assertSame(25 * 8 * 60, $again->balance_minutes);
        $this->assertSame(1, DB::table('leave_balance_transactions')->where('type', 'carry_over')->count());
    }

    public function test_carry_over_without_cap_moves_full_remaining_balance(): void
    {
        $employee = $this->employee('2025-01-01');
        $type = $this->type([
            'annual_days' => 20,
            'accrual_mode' => LeaveAccrualMode::Yearly,
            'carry_over' => true,
            'max_carry_over_days' => 0,
        ]);
        $service = app(LeaveBalanceService::class);

        Carbon::setTestNow(Carbon::parse('2026-06-01 09:00:00'));
        $service->ensureBalance($employee, $type, 2026);
        $service->charge($employee, $type, LeaveTransactionType::Deduct, 12, LeaveUnit::Days, 'إجازة');

        Carbon::setTestNow(Carbon::parse('2027-01-05 09:00:00'));
        $next = $service->ensureBalance($employee, $type, 2027);

        $this->assertSame((20 + 8) * 8 * 60, $next->balance_minutes);
        $this->assertSame(8 * 8 * 60, $next->carried_minutes);
    }

    public function test_no_carry_over_when_disabled(): void
    {
        $employee = $this->employee('2025-01-01');
        $type = $this->type([
            'annual_days' => 20,
            'accrual_mode' => LeaveAccrualMode::Yearly,
            'carry_over' => false,
        ]);
        $service = app(LeaveBalanceService::class);

        Carbon::setTestNow(Carbon::parse('2026-06-01 09:00:00'));
        $service->ensureBalance($employee, $type, 2026);
        $service->charge($employee, $type, LeaveTransactionType::Add, 2, LeaveUnit::Days, 'شحن');

        Carbon::setTestNow(Carbon::parse('2027-01-05 09:00:00'));
        $next = $service->ensureBalance($employee, $type, 2027);

        $this->assertSame(20 * 8 * 60, $next->balance_minutes);
        $this->assertSame(0, $next->carried_minutes);
        $this->assertSame(0, DB::table('leave_balance_transactions')->where('type', 'carry_over')->count());
    }

    public function test_command_accrues_active_employees_and_skips_inactive(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-03-15 09:00:00'));

        $active = $this->employee('2025-01-01', 'ACC-1001');
        $inactive = Employee::query()->create([
            'employee_number' => 'ACC-1002',
            'full_name_ar' => 'موظف موقوف',
            'hire_date' => '2025-01-01',
            'daily_hours' => 8,
            'status' => 'suspended',
        ]);

        $type = $this->type(['annual_days' => 12]);

        Artisan::call('hr:accrue-leave', ['--year' => 2026]);

        $this->assertSame(3 * 8 * 60, EmployeeLeaveBalance::query()->where('employee_id', $active->id)->value('balance_minutes'));
        $this->assertNull(EmployeeLeaveBalance::query()->where('employee_id', $inactive->id)->first());
    }

    public function test_balance_preview_and_approval_hint_show_before_and_after(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-03-02 09:00:00'));

        $employee = $this->employee('2025-01-01');
        $type = $this->type(['annual_days' => 12, 'accrual_mode' => LeaveAccrualMode::Yearly]);
        $service = app(LeaveBalanceService::class);
        $service->ensureBalance($employee, $type, 2026);

        $request = LeaveRequest::query()->create([
            'employee_id' => $employee->id,
            'leave_type_id' => $type->id,
            'start_date' => '2026-03-09',
            'end_date' => '2026-03-10',
            'unit' => 'days',
            'days' => 2,
            'reason' => 'اختبار',
            'status' => LeaveRequestStatus::Pending,
            'submitted_at' => Carbon::now(),
        ])->load(['employee', 'leaveType']);

        $check = $service->checkForRequest($request);

        $this->assertSame(12.0, (float) $check['balance_days']);
        $this->assertSame(2.0, (float) $check['requested_days']);
        $this->assertSame(10.0, (float) $check['after_days']);
        $this->assertTrue($check['sufficient']);

        $hint = $service->approvalHint($request);
        $this->assertStringContainsString('12', $hint);
        $this->assertStringContainsString('10', $hint);

        // Spend the balance, then the preview must flag it.
        $service->charge($employee, $type, LeaveTransactionType::Deduct, 11, LeaveUnit::Days, 'استهلاك');
        $check = $service->checkForRequest($request->refresh()->load(['employee', 'leaveType']));

        $this->assertFalse($check['sufficient']);
        $this->assertStringContainsString('غير كافٍ', $service->approvalHint($request));
    }

    public function test_request_page_shows_balance_verification_before_approval(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-03-02 09:00:00'));

        $employee = $this->employee('2025-01-01');
        $type = $this->type(['annual_days' => 12, 'accrual_mode' => LeaveAccrualMode::Yearly]);
        $service = app(LeaveBalanceService::class);
        $service->ensureBalance($employee, $type, 2026);

        $request = LeaveRequest::query()->create([
            'employee_id' => $employee->id,
            'leave_type_id' => $type->id,
            'start_date' => '2026-03-09',
            'end_date' => '2026-03-09',
            'unit' => 'days',
            'days' => 1,
            'reason' => 'اختبار العرض',
            'status' => LeaveRequestStatus::Pending,
            'submitted_at' => Carbon::now(),
        ]);

        $admin = User::factory()->create(['is_active' => true]);
        $admin->assignRole('super_admin');

        $this->actingAs($admin)
            ->get("/admin/leave-requests/{$request->id}")
            ->assertOk()
            ->assertSee('التحقق من رصيد الإجازة قبل الاعتماد')
            ->assertSee('الرصيد كافٍ')
            ->assertSee('المطلوب للطلب');
    }

    public function test_leave_type_admin_can_switch_to_monthly_accrual(): void
    {
        $admin = User::factory()->create(['is_active' => true]);
        $admin->assignRole('super_admin');

        $this->actingAs($admin)->post('/admin/leave-types', [
            'code' => 'monthly-test',
            'name_ar' => 'إجازة شهرية',
            'annual_days' => 18,
            'accrual_mode' => 'monthly',
            'carry_over' => 1,
            'max_carry_over_days' => 6,
            'deducts_balance' => 1,
            'requires_approval' => 1,
            'is_active' => 1,
        ])->assertRedirect();

        $this->assertDatabaseHas('leave_types', [
            'code' => 'monthly-test',
            'accrual_mode' => 'monthly',
            'carry_over' => 1,
            'max_carry_over_days' => 6,
        ]);
    }
}
