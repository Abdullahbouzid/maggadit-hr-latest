<?php

namespace Tests\Feature;

use App\Enums\LeaveRequestStatus;
use App\Enums\LeaveUnit;
use App\Models\AttendanceEvent;
use App\Models\AttendanceRecord;
use App\Models\Employee;
use App\Models\EmployeeTransfer;
use App\Models\LeaveRequest;
use App\Models\LeaveType;
use App\Models\OfficialHoliday;
use App\Models\User;
use App\Models\WorkLocation;
use App\Services\Leave\LeaveBalanceService;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Tests\TestCase;

class AdminDeleteTest extends TestCase
{
    use RefreshDatabase;

    private Employee $employee;

    private WorkLocation $location;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow(Carbon::parse('2026-03-02 09:00:00'));
        $this->seed(RolesAndPermissionsSeeder::class);

        $this->location = WorkLocation::query()->create([
            'code' => 'HQ',
            'name_ar' => 'المقر الرئيسي',
            'latitude' => 32.8872,
            'longitude' => 13.1913,
            'geofence_radius_m' => 100,
        ]);

        $this->employee = Employee::query()->create([
            'employee_number' => 'EMP-9001',
            'full_name_ar' => 'موظف اختبار',
            'hire_date' => '2025-01-01',
            'work_location_id' => $this->location->id,
            'daily_hours' => 8,
        ]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    private function user(string $email = 'admin@maggadit.ly'): User
    {
        $user = User::query()->firstOrCreate(
            ['email' => $email],
            ['name' => 'Test User', 'password' => bcrypt('password'), 'is_active' => true],
        );

        if ($email === 'supervisor@maggadit.ly' && ! $user->hasRole('supervisor')) {
            $user->assignRole('supervisor');
        }

        return $user;
    }

    private function employeeWithoutLocation(): Employee
    {
        return Employee::query()->create([
            'employee_number' => 'EMP-9002',
            'full_name_ar' => 'موظف بلا موقع',
            'hire_date' => '2025-01-01',
            'daily_hours' => 8,
        ]);
    }

    public function test_employee_delete_soft_deletes_and_disables_linked_user(): void
    {
        $user = User::factory()->create(['is_active' => true]);
        $this->employee->update(['user_id' => $user->id]);
        $user->createToken('app');

        $this->actingAs($this->user())
            ->delete(route('admin.employees.destroy', $this->employee))
            ->assertRedirect(route('admin.employees.index'));

        $this->assertSoftDeleted('employees', ['id' => $this->employee->id]);
        $this->assertFalse($user->fresh()->is_active);
        $this->assertSame(0, $user->tokens()->count());
    }

    public function test_employee_delete_is_blocked_for_direct_manager(): void
    {
        $report = $this->employeeWithoutLocation();
        $report->update(['manager_id' => $this->employee->id]);

        $this->actingAs($this->user())
            ->delete(route('admin.employees.destroy', $this->employee))
            ->assertSessionHasErrors('employee');

        $this->assertNotSoftDeleted('employees', ['id' => $this->employee->id]);
    }

    public function test_employee_delete_requires_permission(): void
    {
        $this->actingAs($this->user('supervisor@maggadit.ly'))
            ->delete(route('admin.employees.destroy', $this->employee))
            ->assertForbidden();

        $this->assertNotSoftDeleted('employees', ['id' => $this->employee->id]);
    }

    public function test_location_delete_is_blocked_while_employees_are_assigned(): void
    {
        $this->actingAs($this->user())
            ->delete(route('admin.locations.destroy', $this->location))
            ->assertSessionHasErrors('location');

        $this->assertNotSoftDeleted('work_locations', ['id' => $this->location->id]);
    }

    public function test_location_delete_succeeds_once_employees_moved(): void
    {
        $other = WorkLocation::query()->create(['code' => 'BR1', 'name_ar' => 'فرع أول']);
        $this->employee->update(['work_location_id' => $other->id]);

        $this->actingAs($this->user())
            ->delete(route('admin.locations.destroy', $this->location))
            ->assertRedirect(route('admin.locations.index'));

        $this->assertSoftDeleted('work_locations', ['id' => $this->location->id]);
    }

    public function test_attendance_record_can_be_deleted_with_permission(): void
    {
        $record = AttendanceRecord::query()->create([
            'employee_id' => $this->employee->id,
            'work_location_id' => $this->location->id,
            'work_date' => '2026-03-01',
            'check_in_at' => '2026-03-01 08:00:00',
            'status' => 'present',
        ]);

        $this->actingAs($this->user())
            ->delete(route('admin.attendance.destroy', $record))
            ->assertRedirect(route('admin.attendance.index'));

        $this->assertSoftDeleted('attendance_records', ['id' => $record->id]);
    }

    public function test_attendance_delete_requires_permission(): void
    {
        $record = AttendanceRecord::query()->create([
            'employee_id' => $this->employee->id,
            'work_date' => '2026-03-01',
            'status' => 'present',
        ]);

        $this->actingAs($this->user('supervisor@maggadit.ly'))
            ->delete(route('admin.attendance.destroy', $record))
            ->assertForbidden();
    }

    public function test_rejected_attendance_attempt_can_be_deleted(): void
    {
        $event = AttendanceEvent::query()->create([
            'employee_id' => $this->employee->id,
            'type' => 'check_in',
            'event_at' => '2026-03-01 08:00:00',
            'result' => 'rejected',
            'rejection_reason' => 'خارج النطاق',
        ]);

        $this->actingAs($this->user())
            ->delete(route('admin.attendance.review.destroy', $event))
            ->assertRedirect(route('admin.attendance.review'));

        $this->assertDatabaseMissing('attendance_events', ['id' => $event->id]);
    }

    public function test_pending_leave_request_is_deleted(): void
    {
        $type = $this->annualType();
        $request = $this->leaveRequest($type, LeaveRequestStatus::Pending);

        $this->actingAs($this->user())
            ->delete(route('admin.leave-requests.destroy', $request))
            ->assertRedirect(route('admin.leave-requests.index'));

        $this->assertSoftDeleted('leave_requests', ['id' => $request->id]);
    }

    public function test_approved_leave_request_delete_restores_balance(): void
    {
        $type = $this->annualType();
        $request = $this->leaveRequest($type, LeaveRequestStatus::Pending);

        $balances = app(LeaveBalanceService::class);
        $balance = $balances->ensureBalance($this->employee, $type, 2026);
        $before = $balance->balance_minutes;

        $request->update(['status' => LeaveRequestStatus::Approved]);
        $balances->deductForRequest($request, $this->user());
        $this->assertSame($before - 2 * 8 * 60, $balance->fresh()->balance_minutes);

        $this->actingAs($this->user())
            ->delete(route('admin.leave-requests.destroy', $request))
            ->assertRedirect(route('admin.leave-requests.index'));

        $this->assertSame($before, $balance->fresh()->balance_minutes);
        $this->assertSoftDeleted('leave_requests', ['id' => $request->id]);
    }

    public function test_leave_type_delete_is_blocked_when_balances_exist(): void
    {
        $type = $this->annualType();
        app(LeaveBalanceService::class)->ensureBalance($this->employee, $type, 2026);

        $this->actingAs($this->user())
            ->delete(route('admin.leave-types.destroy', $type))
            ->assertSessionHasErrors('leave_type');

        $this->assertNotSoftDeleted('leave_types', ['id' => $type->id]);
    }

    public function test_unused_leave_type_is_deleted(): void
    {
        $type = LeaveType::query()->create(['code' => 'unused', 'name_ar' => 'نوع غير مستخدم']);

        $this->actingAs($this->user())
            ->delete(route('admin.leave-types.destroy', $type))
            ->assertRedirect(route('admin.leave-types.index'));

        $this->assertSoftDeleted('leave_types', ['id' => $type->id]);
    }

    public function test_holiday_is_deleted(): void
    {
        $holiday = OfficialHoliday::query()->create([
            'name_ar' => 'عيد اختبار',
            'start_date' => '2026-04-01',
            'end_date' => '2026-04-02',
        ]);

        $this->actingAs($this->user())
            ->delete(route('admin.holidays.destroy', $holiday))
            ->assertRedirect(route('admin.holidays.index'));

        $this->assertSoftDeleted('official_holidays', ['id' => $holiday->id]);
    }

    public function test_latest_transfer_delete_reverts_employee_location(): void
    {
        $target = WorkLocation::query()->create(['code' => 'BR2', 'name_ar' => 'فرع ثانٍ']);

        $transfer = EmployeeTransfer::query()->create([
            'employee_id' => $this->employee->id,
            'from_location_id' => $this->location->id,
            'to_location_id' => $target->id,
            'transferred_at' => '2026-02-01',
        ]);
        $this->employee->update(['work_location_id' => $target->id]);

        $this->actingAs($this->user())
            ->delete(route('admin.transfers.destroy', $transfer))
            ->assertRedirect(route('admin.transfers.index'));

        $this->assertDatabaseMissing('employee_transfers', ['id' => $transfer->id]);
        $this->assertSame($this->location->id, $this->employee->fresh()->work_location_id);
    }

    public function test_older_transfer_cannot_be_deleted(): void
    {
        $target = WorkLocation::query()->create(['code' => 'BR3', 'name_ar' => 'فرع ثالث']);

        $older = EmployeeTransfer::query()->create([
            'employee_id' => $this->employee->id,
            'from_location_id' => $this->location->id,
            'to_location_id' => $target->id,
            'transferred_at' => '2026-01-01',
        ]);
        EmployeeTransfer::query()->create([
            'employee_id' => $this->employee->id,
            'from_location_id' => $target->id,
            'to_location_id' => $this->location->id,
            'transferred_at' => '2026-02-01',
        ]);

        $this->actingAs($this->user())
            ->delete(route('admin.transfers.destroy', $older))
            ->assertSessionHasErrors('transfer');

        $this->assertDatabaseHas('employee_transfers', ['id' => $older->id]);
    }

    public function test_user_cannot_delete_own_account(): void
    {
        $admin = $this->user();

        $this->actingAs($admin)
            ->delete(route('admin.users.destroy', $admin))
            ->assertSessionHasErrors('user');

        $this->assertDatabaseHas('users', ['id' => $admin->id]);
    }

    public function test_user_delete_removes_account_and_roles(): void
    {
        $target = User::factory()->create();
        $target->assignRole('employee');

        $this->actingAs($this->user())
            ->delete(route('admin.users.destroy', $target))
            ->assertRedirect(route('admin.users.index'));

        $this->assertDatabaseMissing('users', ['id' => $target->id]);
        $this->assertDatabaseMissing('model_has_roles', ['model_id' => $target->id, 'model_type' => User::class]);
    }

    public function test_single_notification_can_be_deleted(): void
    {
        $notification = DatabaseNotification::query()->create([
            'id' => (string) Str::uuid(),
            'type' => 'App\Notifications\TestNotification',
            'notifiable_type' => User::class,
            'notifiable_id' => $this->user()->id,
            'data' => ['title' => 'اختبار', 'body' => 'نص'],
            'read_at' => null,
        ]);

        $this->actingAs($this->user())
            ->delete(route('admin.notifications.destroy', $notification->id))
            ->assertRedirect();

        $this->assertDatabaseMissing('notifications', ['id' => $notification->id]);
    }

    public function test_read_notifications_can_be_cleared(): void
    {
        $user = $this->user();

        foreach ([now()->subDay(), now()] as $index => $time) {
            DatabaseNotification::query()->create([
                'id' => (string) Str::uuid(),
                'type' => 'App\Notifications\TestNotification',
                'notifiable_type' => User::class,
                'notifiable_id' => $user->id,
                'data' => ['title' => 'اختبار', 'body' => 'نص'],
                'read_at' => $index === 0 ? $time : null,
            ]);
        }

        $this->actingAs($user)->delete(route('admin.notifications.clear'))->assertRedirect();

        $this->assertSame(1, DatabaseNotification::query()->count());
        $this->assertSame(1, DatabaseNotification::query()->whereNull('read_at')->count());
    }

    public function test_delete_actions_are_rendered_for_authorised_user(): void
    {
        $this->actingAs($this->user())
            ->get(route('admin.employees.index'))
            ->assertOk()
            ->assertSee('value="DELETE"', false)
            ->assertSee(__('حذف الموظف'), false);

        $this->actingAs($this->user())
            ->get(route('admin.locations.index'))
            ->assertOk()
            ->assertSee(__('حذف موقع العمل'), false);
    }

    public function test_delete_actions_are_hidden_without_permission(): void
    {
        $this->actingAs($this->user('supervisor@maggadit.ly'))
            ->get(route('admin.employees.index'))
            ->assertOk()
            ->assertDontSee('value="DELETE"', false);

        $this->actingAs($this->user('supervisor@maggadit.ly'))
            ->get(route('admin.locations.index'))
            ->assertOk()
            ->assertDontSee(__('حذف موقع العمل'), false);
    }

    private function annualType(): LeaveType
    {
        return LeaveType::query()->create([
            'code' => 'annual',
            'name_ar' => 'إجازة سنوية',
            'annual_days' => 20,
            'deducts_balance' => true,
            'requires_approval' => true,
        ]);
    }

    private function leaveRequest(LeaveType $type, LeaveRequestStatus $status): LeaveRequest
    {
        return LeaveRequest::query()->create([
            'employee_id' => $this->employee->id,
            'leave_type_id' => $type->id,
            'start_date' => '2026-03-10',
            'end_date' => '2026-03-11',
            'unit' => LeaveUnit::Days,
            'days' => 2,
            'reason' => 'اختبار',
            'status' => $status,
        ]);
    }
}
