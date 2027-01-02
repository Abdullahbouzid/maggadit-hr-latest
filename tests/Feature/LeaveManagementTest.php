<?php

namespace Tests\Feature;

use App\Enums\LeaveRequestStatus;
use App\Enums\LeaveTransactionType;
use App\Enums\LeaveUnit;
use App\Exceptions\LeaveException;
use App\Models\Employee;
use App\Models\EmployeeLeaveBalance;
use App\Models\LeaveRequest;
use App\Models\LeaveType;
use App\Models\User;
use App\Models\WorkSchedule;
use App\Services\Leave\LeaveBalanceService;
use App\Services\Leave\LeaveRequestService;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class LeaveManagementTest extends TestCase
{
    use RefreshDatabase;

    private Employee $employee;

    private LeaveType $annual;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow(Carbon::parse('2026-03-01 09:00:00'));
        $this->seed(RolesAndPermissionsSeeder::class);

        $this->annual = LeaveType::query()->create([
            'code' => 'annual',
            'name_ar' => 'إجازة سنوية',
            'annual_days' => 20,
            'deducts_balance' => true,
            'requires_approval' => true,
        ]);

        $this->employee = Employee::query()->create([
            'employee_number' => 'EMP-0100',
            'full_name_ar' => 'سالم الاختبار',
            'hire_date' => '2025-01-01',
            'daily_hours' => 8,
        ]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_request_without_working_days_is_rejected_on_submit(): void
    {
        $employee = $this->employee;
        $employee->forceFill(['work_location_id' => null])->save();

        $this->expectException(LeaveException::class);

        app(LeaveRequestService::class)->submit($employee, [
            'leave_type_id' => $this->annual->id,
            'start_date' => '2026-03-06',
            'end_date' => '2026-03-07',
            'reason' => 'نهاية أسبوع فقط',
        ]);
    }

    public function test_approving_a_zero_duration_request_fails_without_writing_a_transaction(): void
    {
        $balances = app(LeaveBalanceService::class);
        $balance = $balances->ensureBalance($this->employee, $this->annual, 2026);
        $before = $balance->balance_minutes;

        $request = LeaveRequest::query()->create([
            'employee_id' => $this->employee->id,
            'leave_type_id' => $this->annual->id,
            'start_date' => '2026-03-02',
            'end_date' => '2026-03-02',
            'days' => 0,
            'hours' => null,
            'reason' => 'طلب بدون مدة',
            'status' => LeaveRequestStatus::Pending,
            'submitted_at' => Carbon::now(),
        ]);

        try {
            app(LeaveRequestService::class)->approve($request, User::factory()->create());
            $this->fail('Expected the approval to be rejected.');
        } catch (\InvalidArgumentException $e) {
            $this->assertStringContainsString('مدة صالحة', $e->getMessage());
        }

        $this->assertSame($before, $balance->refresh()->balance_minutes);
        $this->assertSame(LeaveRequestStatus::Pending, $request->refresh()->status);
        $this->assertDatabaseMissing('leave_balance_transactions', ['leave_request_id' => $request->id]);
    }

    public function test_balance_is_initialised_from_leave_type(): void
    {
        $balance = app(LeaveBalanceService::class)->ensureBalance($this->employee, $this->annual, 2026);

        $this->assertSame(20 * 8 * 60, $balance->balance_minutes);
    }

    public function test_charge_records_transaction_in_days(): void
    {
        $service = app(LeaveBalanceService::class);
        $service->ensureBalance($this->employee, $this->annual, 2026);

        $transaction = $service->charge(
            $this->employee,
            $this->annual,
            LeaveTransactionType::Add,
            5,
            LeaveUnit::Days,
            'رصيد افتتاحي',
        );

        $this->assertSame(5 * 8 * 60, $transaction->minutes);
        $this->assertSame(20 * 8 * 60 + 5 * 8 * 60, $transaction->balance_after_minutes);

        $balance = EmployeeLeaveBalance::query()->firstOrFail();
        $this->assertSame(25 * 8 * 60, $balance->balance_minutes);
    }

    public function test_charge_half_day_uses_half_daily_hours(): void
    {
        $service = app(LeaveBalanceService::class);
        $service->ensureBalance($this->employee, $this->annual, 2026);

        $transaction = $service->charge($this->employee, $this->annual, LeaveTransactionType::Add, 1, LeaveUnit::HalfDay);

        $this->assertSame(4 * 60, $transaction->minutes);
    }

    public function test_leave_days_count_friday_when_it_is_a_working_day(): void
    {
        $schedule = WorkSchedule::query()->create([
            'name' => 'أسبوع كامل',
            'type' => 'fixed',
            'daily_hours' => 8,
            'start_time' => '08:00',
            'end_time' => '16:00',
            'work_days' => [5],
            'is_active' => true,
        ]);

        $schedule->days()->create([
            'weekday' => 5,
            'is_working_day' => true,
            'start_time' => '08:00',
            'end_time' => '16:00',
        ]);

        $this->employee->update(['work_schedule_id' => $schedule->id]);

        $days = app(LeaveRequestService::class)->countDays(
            $this->employee->refresh(),
            $this->annual,
            Carbon::parse('2026-03-06'),
            Carbon::parse('2026-03-06'),
        );

        $this->assertSame(1.0, $days);
    }

    private function hrUser(): User
    {
        $user = User::factory()->create(['is_active' => true]);
        $user->assignRole('hr_manager');

        return $user;
    }

    private function managerFor(Employee $employee): User
    {
        $user = User::factory()->create(['is_active' => true]);
        $user->assignRole('supervisor');

        $manager = Employee::query()->create([
            'user_id' => $user->id,
            'employee_number' => 'EMP-MGR-0100',
            'full_name_ar' => 'مدير الاختبار',
            'hire_date' => '2024-01-01',
            'daily_hours' => 8,
        ]);

        $employee->forceFill(['manager_id' => $manager->id])->save();

        return $user;
    }

    public function test_approving_request_deducts_balance(): void
    {
        $service = app(LeaveRequestService::class);
        $approver = $this->hrUser();

        $request = $service->submit($this->employee, [
            'leave_type_id' => $this->annual->id,
            'start_date' => '2026-03-09',
            'end_date' => '2026-03-11',
            'unit' => 'days',
            'reason' => 'سفر عائلي',
        ]);

        $this->assertSame(LeaveRequestStatus::Pending, $request->status);
        $this->assertSame(3.0, (float) $request->days);

        $service->approve($request, $approver);

        $balance = EmployeeLeaveBalance::query()->firstOrFail();
        $this->assertSame((20 - 3) * 8 * 60, $balance->balance_minutes);
    }

    public function test_rejecting_request_keeps_balance(): void
    {
        $service = app(LeaveRequestService::class);
        $approver = $this->hrUser();

        $request = $service->submit($this->employee, [
            'leave_type_id' => $this->annual->id,
            'start_date' => '2026-03-09',
            'end_date' => '2026-03-09',
            'reason' => 'ظرف طارئ',
        ]);

        $service->reject($request, $approver, 'ضغط عمل');

        $balance = EmployeeLeaveBalance::query()->firstOrFail();
        $this->assertSame(20 * 8 * 60, $balance->balance_minutes);
    }

    public function test_overlapping_requests_are_rejected(): void
    {
        $service = app(LeaveRequestService::class);

        $service->submit($this->employee, [
            'leave_type_id' => $this->annual->id,
            'start_date' => '2026-03-09',
            'end_date' => '2026-03-11',
            'reason' => 'إجازة أولى',
        ]);

        $this->expectException(LeaveException::class);

        $service->submit($this->employee, [
            'leave_type_id' => $this->annual->id,
            'start_date' => '2026-03-10',
            'end_date' => '2026-03-12',
            'reason' => 'إجازة متداخلة',
        ]);
    }

    public function test_cancelling_approved_request_restores_balance(): void
    {
        $service = app(LeaveRequestService::class);
        $approver = $this->hrUser();

        $request = $service->submit($this->employee, [
            'leave_type_id' => $this->annual->id,
            'start_date' => '2026-03-09',
            'end_date' => '2026-03-09',
            'reason' => 'إجازة',
        ]);

        $service->approve($request, $approver);
        $service->cancel($request->refresh(), $approver);

        $balance = EmployeeLeaveBalance::query()->firstOrFail();
        $this->assertSame(20 * 8 * 60, $balance->balance_minutes);
        $this->assertSame(LeaveRequestStatus::Cancelled, LeaveRequest::query()->firstOrFail()->status);
    }

    public function test_manager_approval_moves_request_to_hr_without_deducting_balance(): void
    {
        $service = app(LeaveRequestService::class);
        $manager = $this->managerFor($this->employee);
        $hr = $this->hrUser();

        $request = $service->submit($this->employee->refresh(), [
            'leave_type_id' => $this->annual->id,
            'start_date' => '2026-03-09',
            'end_date' => '2026-03-11',
            'unit' => 'days',
            'reason' => 'سفر عائلي',
        ]);

        $this->assertSame(2, $request->approvals()->count());
        $this->assertDatabaseHas('leave_approvals', [
            'leave_request_id' => $request->id,
            'approver_id' => $manager->id,
            'level' => 1,
            'status' => 'pending',
        ]);
        $this->assertDatabaseHas('leave_approvals', [
            'leave_request_id' => $request->id,
            'level' => 2,
            'status' => 'pending',
        ]);

        $balance = EmployeeLeaveBalance::query()->firstOrFail();
        $before = $balance->balance_minutes;

        $afterManager = $service->approve($request, $manager, 'موافق');

        $this->assertSame(LeaveRequestStatus::Pending, $afterManager->status);
        $this->assertSame($before, $balance->refresh()->balance_minutes);
        $this->assertDatabaseMissing('leave_balance_transactions', ['type' => 'deduct']);
        $this->assertDatabaseHas('leave_approvals', [
            'leave_request_id' => $request->id,
            'level' => 1,
            'status' => 'approved',
            'approver_id' => $manager->id,
        ]);
        $this->assertDatabaseHas('leave_approvals', [
            'leave_request_id' => $request->id,
            'level' => 2,
            'status' => 'pending',
        ]);

        $this->assertDatabaseHas('notifications', ['notifiable_id' => $manager->id]);

        $final = $service->approve($request->refresh(), $hr, 'معتمد');

        $this->assertSame(LeaveRequestStatus::Approved, $final->status);
        $this->assertSame((20 - 3) * 8 * 60, $balance->refresh()->balance_minutes);
        $this->assertDatabaseHas('leave_approvals', [
            'leave_request_id' => $request->id,
            'level' => 2,
            'status' => 'approved',
            'approver_id' => $hr->id,
        ]);
        $this->assertDatabaseHas('leave_balance_transactions', [
            'leave_request_id' => $request->id,
            'employee_id' => $this->employee->id,
            'type' => 'deduct',
            'quantity' => 3,
            'unit' => 'days',
            'minutes' => -3 * 8 * 60,
            'created_by' => $hr->id,
        ]);
    }

    public function test_hr_can_finalize_directly_even_before_manager_approval(): void
    {
        $service = app(LeaveRequestService::class);
        $this->managerFor($this->employee);
        $hr = $this->hrUser();

        $request = $service->submit($this->employee->refresh(), [
            'leave_type_id' => $this->annual->id,
            'start_date' => '2026-03-09',
            'end_date' => '2026-03-09',
            'reason' => 'ظرف عائلي',
        ]);

        $approved = $service->approve($request, $hr);

        $this->assertSame(LeaveRequestStatus::Approved, $approved->status);
        $this->assertSame(0, $approved->approvals()->where('status', 'pending')->count());
        $this->assertSame((20 - 1) * 8 * 60, EmployeeLeaveBalance::query()->firstOrFail()->balance_minutes);
    }

    public function test_non_hr_cannot_finalize_when_hr_stage_is_pending(): void
    {
        $service = app(LeaveRequestService::class);
        $supervisor = User::factory()->create(['is_active' => true]);
        $supervisor->assignRole('supervisor');

        $request = $service->submit($this->employee, [
            'leave_type_id' => $this->annual->id,
            'start_date' => '2026-03-09',
            'end_date' => '2026-03-09',
            'reason' => 'إجازة',
        ]);

        try {
            $service->approve($request, $supervisor);
            $this->fail('Expected the HR-only guard to reject the approval.');
        } catch (LeaveException $e) {
            $this->assertStringContainsString('النهائي', $e->getMessage());
        }

        $this->assertSame(LeaveRequestStatus::Pending, $request->refresh()->status);
        $this->assertSame(20 * 8 * 60, EmployeeLeaveBalance::query()->firstOrFail()->balance_minutes);
        $this->assertDatabaseMissing('leave_balance_transactions', ['type' => 'deduct']);
    }

    public function test_final_approval_fails_when_balance_is_no_longer_enough(): void
    {
        $service = app(LeaveRequestService::class);
        $hr = $this->hrUser();

        $request = $service->submit($this->employee, [
            'leave_type_id' => $this->annual->id,
            'start_date' => '2026-03-09',
            'end_date' => '2026-03-11',
            'reason' => 'سفر',
        ]);

        EmployeeLeaveBalance::query()->update(['balance_minutes' => 1 * 8 * 60]);

        try {
            $service->approve($request, $hr);
            $this->fail('Expected the insufficient-balance guard to reject the approval.');
        } catch (\InvalidArgumentException $e) {
            $this->assertStringContainsString('غير كافٍ', $e->getMessage());
        }

        $this->assertSame(LeaveRequestStatus::Pending, $request->refresh()->status);
        $this->assertSame(1 * 8 * 60, EmployeeLeaveBalance::query()->firstOrFail()->balance_minutes);
        $this->assertDatabaseMissing('leave_balance_transactions', ['type' => 'deduct']);
    }

    public function test_half_day_request_deducts_half_daily_hours(): void
    {
        $service = app(LeaveRequestService::class);
        $hr = $this->hrUser();

        $request = $service->submit($this->employee, [
            'leave_type_id' => $this->annual->id,
            'start_date' => '2026-03-09',
            'end_date' => '2026-03-09',
            'unit' => 'half_day',
            'reason' => 'موعد طبي',
        ]);

        $this->assertSame(0.5, (float) $request->days);
        $this->assertNull($request->hours);

        $service->approve($request, $hr);

        $this->assertSame((20 * 8 - 4) * 60, EmployeeLeaveBalance::query()->firstOrFail()->balance_minutes);
        $this->assertDatabaseHas('leave_balance_transactions', [
            'leave_request_id' => $request->id,
            'unit' => 'half_day',
            'quantity' => 1,
            'minutes' => -4 * 60,
        ]);
    }

    public function test_hourly_request_deducts_requested_hours_not_a_full_day(): void
    {
        $service = app(LeaveRequestService::class);
        $hr = $this->hrUser();

        $request = $service->submit($this->employee, [
            'leave_type_id' => $this->annual->id,
            'start_date' => '2026-03-10',
            'end_date' => '2026-03-10',
            'unit' => 'hours',
            'hours' => 4,
            'reason' => 'أمر إداري',
        ]);

        $this->assertSame(0.0, (float) $request->days);
        $this->assertSame(4.0, (float) $request->hours);

        $service->approve($request, $hr);

        $this->assertSame((20 * 8 - 4) * 60, EmployeeLeaveBalance::query()->firstOrFail()->balance_minutes);
        $this->assertDatabaseHas('leave_balance_transactions', [
            'leave_request_id' => $request->id,
            'unit' => 'hours',
            'quantity' => 4,
            'minutes' => -4 * 60,
        ]);
    }

    public function test_submit_rejects_request_exceeding_available_balance(): void
    {
        $this->annual->forceFill(['annual_days' => 1])->save();

        $this->expectException(LeaveException::class);

        app(LeaveRequestService::class)->submit($this->employee, [
            'leave_type_id' => $this->annual->id,
            'start_date' => '2026-03-09',
            'end_date' => '2026-03-11',
            'reason' => 'يتجاوز الرصيد',
        ]);
    }

    public function test_admin_panel_endpoint_runs_manager_then_hr_approval_and_deducts(): void
    {
        $manager = $this->managerFor($this->employee);
        $manager->syncRoles(['branch_manager']);

        $hr = $this->hrUser();
        $hr->syncRoles(['admin']);

        $service = app(LeaveRequestService::class);

        $request = $service->submit($this->employee->refresh(), [
            'leave_type_id' => $this->annual->id,
            'start_date' => '2026-03-09',
            'end_date' => '2026-03-10',
            'reason' => 'إجازة عائلية',
        ]);

        $this->actingAs($manager)
            ->post("/admin/leave-requests/{$request->id}/approve")
            ->assertRedirect("/admin/leave-requests/{$request->id}");

        $this->assertSame(LeaveRequestStatus::Pending, $request->refresh()->status);
        $this->assertSame(20 * 8 * 60, EmployeeLeaveBalance::query()->firstOrFail()->balance_minutes);
        $this->assertSame('approved', $request->approvals()->where('level', 1)->value('status'));
        $this->assertSame('pending', $request->approvals()->where('level', 2)->value('status'));

        $this->actingAs($hr)
            ->post("/admin/leave-requests/{$request->id}/approve")
            ->assertRedirect("/admin/leave-requests/{$request->id}");

        $this->assertSame(LeaveRequestStatus::Approved, $request->refresh()->status);
        $this->assertSame((20 - 2) * 8 * 60, EmployeeLeaveBalance::query()->firstOrFail()->balance_minutes);
        $this->assertSame($hr->id, $request->decided_by);
        $this->assertDatabaseHas('leave_balance_transactions', [
            'leave_request_id' => $request->id,
            'type' => 'deduct',
            'quantity' => 2,
            'unit' => 'days',
        ]);
    }
}
