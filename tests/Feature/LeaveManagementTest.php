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
        $this->assertDatabaseCount('leave_balance_transactions', 0);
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

    public function test_approving_request_deducts_balance(): void
    {
        $service = app(LeaveRequestService::class);
        $approver = User::factory()->create();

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
        $approver = User::factory()->create();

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
        $approver = User::factory()->create();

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
}
