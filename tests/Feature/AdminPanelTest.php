<?php

namespace Tests\Feature;

use App\Models\AttendanceEvent;
use App\Models\AttendanceRecord;
use App\Models\Department;
use App\Models\Employee;
use App\Models\EmployeeTransfer;
use App\Models\JobPosition;
use App\Models\LeaveRequest;
use App\Models\LeaveType;
use App\Models\OfficialHoliday;
use App\Models\User;
use App\Models\WorkLocation;
use App\Models\WorkSchedule;
use App\Models\WorkShift;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class AdminPanelTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow(Carbon::parse('2026-03-02 09:00:00'));
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    public function test_guest_is_redirected_to_custom_login(): void
    {
        $this->get('/admin')->assertRedirect(route('admin.login'));
        $this->get('/login')->assertOk()->assertSee('Maggadit Attendance');
    }

    public function test_authenticated_admin_sees_dashboard(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('super_admin');

        $this->actingAs($admin)
            ->get('/admin')
            ->assertOk()
            ->assertSee('لوحة التحكم');
    }

    public function test_dashboard_counts_absences_only_for_scheduled_employees(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('super_admin');

        $this->makeScheduledEmployee([1, 2, 3, 4, 5]);

        $this->actingAs($admin)
            ->get('/admin')
            ->assertOk()
            ->assertSee('1')
            ->assertDontSee('يوم راحة — لا دوام مجدول');
    }

    public function test_dashboard_treats_weekly_rest_day_as_no_absence(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-03-07 09:00:00'));

        $admin = User::factory()->create();
        $admin->assignRole('super_admin');

        $this->makeScheduledEmployee([1, 2, 3, 4, 5]);

        $this->actingAs($admin)
            ->get('/admin')
            ->assertOk()
            ->assertSee('يوم راحة');
    }

    private function makeScheduledEmployee(array $weekdays): Employee
    {
        $schedule = WorkSchedule::query()->create([
            'code' => 'STD',
            'name' => 'دوام قياسي',
            'daily_hours' => 8,
            'work_days' => $weekdays,
            'start_time' => '08:00',
            'end_time' => '16:00',
            'is_active' => true,
        ]);

        foreach (range(0, 6) as $weekday) {
            $schedule->days()->create([
                'weekday' => $weekday,
                'is_working_day' => in_array($weekday, $weekdays, true),
                'start_time' => '08:00',
                'end_time' => '16:00',
            ]);
        }

        $location = WorkLocation::query()->create([
            'code' => 'HQ',
            'name_ar' => 'المقر',
            'latitude' => 32.8872,
            'longitude' => 13.1913,
            'geofence_radius_m' => 100,
            'is_active' => true,
        ]);

        return Employee::query()->create([
            'employee_number' => 'EMP-9001',
            'full_name_ar' => 'موظف مجدول',
            'hire_date' => '2025-01-01',
            'work_location_id' => $location->id,
            'work_schedule_id' => $schedule->id,
            'daily_hours' => 8,
            'start_time' => '08:00',
            'end_time' => '16:00',
        ]);
    }

    public function test_all_admin_pages_render(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('super_admin');

        $location = WorkLocation::query()->create([
            'code' => 'HQ',
            'name_ar' => 'المقر الرئيسي',
            'latitude' => 32.8872,
            'longitude' => 13.1913,
            'geofence_radius_m' => 100,
            'is_active' => true,
        ]);

        $employee = Employee::query()->create([
            'employee_number' => 'MGD-0001',
            'full_name_ar' => 'سارة المهدي',
            'hire_date' => '2024-01-01',
            'employment_type' => 'full_time',
            'work_location_id' => $location->id,
            'daily_hours' => 8,
            'start_time' => '08:00',
            'end_time' => '16:00',
            'grace_minutes' => 10,
            'status' => 'active',
        ]);

        LeaveRequest::query()->create([
            'employee_id' => $employee->id,
            'leave_type_id' => LeaveType::query()->create([
                'code' => 'ANNUAL',
                'name_ar' => 'إجازة سنوية',
                'annual_days' => 20,
                'requires_approval' => true,
                'deducts_balance' => true,
                'is_paid' => true,
                'is_active' => true,
            ])->id,
            'start_date' => '2026-03-10',
            'end_date' => '2026-03-11',
            'unit' => 'days',
            'days' => 2,
            'reason' => 'طلب تجريبي',
            'status' => 'pending',
            'submitted_at' => now(),
        ]);

        AttendanceEvent::query()->create([
            'employee_id' => $employee->id,
            'work_location_id' => $location->id,
            'type' => 'check_in',
            'event_at' => now(),
            'latitude' => 32.8900,
            'longitude' => 13.1950,
            'distance_m' => 480,
            'accuracy_m' => 12.5,
            'device' => 'Android 14 · Pixel 7',
            'result' => 'rejected',
            'rejection_reason' => 'outside_geofence',
        ]);

        foreach ([
            '/admin/employees', '/admin/departments', '/admin/attendance',
            '/admin/attendance/review', '/admin/attendance/manual',
            '/admin/leave-requests', '/admin/leave-balances', '/admin/leave-types',
            '/admin/holidays', '/admin/locations', '/admin/reports',
            '/admin/users', '/admin/settings',
        ] as $uri) {
            $this->actingAs($admin)->get($uri)->assertOk();
        }
    }

    public function test_dedicated_create_edit_and_show_pages_render(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('super_admin');

        $location = WorkLocation::query()->create([
            'code' => 'BR1',
            'name_ar' => 'فرع اختبار',
            'latitude' => 32.88,
            'longitude' => 13.19,
            'geofence_radius_m' => 150,
            'is_active' => true,
        ]);

        $department = Department::query()->create(['code' => 'OPS', 'name_ar' => 'العمليات', 'is_active' => true]);

        $position = JobPosition::query()->create([
            'code' => 'OPS-01',
            'title_ar' => 'مشرف عمليات',
            'department_id' => $department->id,
            'is_active' => true,
        ]);

        $schedule = WorkSchedule::query()->create([
            'code' => 'DAY',
            'name' => 'دوام نهاري',
            'type' => 'fixed',
            'daily_hours' => 8,
            'start_time' => '08:00',
            'end_time' => '16:00',
            'grace_minutes' => 10,
            'break_minutes' => 60,
            'is_active' => true,
            'is_default' => true,
        ]);

        $shift = WorkShift::query()->create([
            'work_schedule_id' => $schedule->id,
            'name' => 'صباحي',
            'start_time' => '08:00',
            'end_time' => '16:00',
            'crosses_midnight' => false,
            'is_active' => true,
        ]);

        $employee = Employee::query()->create([
            'employee_number' => 'MGD-9001',
            'full_name_ar' => 'موظف اختبار',
            'hire_date' => '2024-01-01',
            'employment_type' => 'full_time',
            'work_location_id' => $location->id,
            'department_id' => $department->id,
            'job_position_id' => $position->id,
            'work_schedule_id' => $schedule->id,
            'daily_hours' => 8,
            'start_time' => '08:00',
            'end_time' => '16:00',
            'grace_minutes' => 10,
            'status' => 'active',
        ]);

        $leaveType = LeaveType::query()->create([
            'code' => 'ANNUAL2',
            'name_ar' => 'إجازة سنوية',
            'annual_days' => 20,
            'requires_approval' => true,
            'deducts_balance' => true,
            'is_paid' => true,
            'is_active' => true,
        ]);

        $leave = LeaveRequest::query()->create([
            'employee_id' => $employee->id,
            'leave_type_id' => $leaveType->id,
            'start_date' => '2026-04-01',
            'end_date' => '2026-04-02',
            'unit' => 'days',
            'days' => 2,
            'reason' => 'طلب تجريبي',
            'status' => 'pending',
            'submitted_at' => now(),
        ]);

        $holiday = OfficialHoliday::query()->create([
            'name_ar' => 'عطلة اختبار',
            'start_date' => '2026-05-01',
            'end_date' => '2026-05-01',
            'type' => 'public',
            'applies_to_all_locations' => true,
            'is_active' => true,
        ]);

        $record = AttendanceRecord::query()->create([
            'employee_id' => $employee->id,
            'work_location_id' => $location->id,
            'work_date' => '2026-04-05',
            'check_in_at' => '2026-04-05 08:05:00',
            'check_out_at' => '2026-04-05 16:10:00',
            'worked_minutes' => 485,
            'late_minutes' => 5,
            'raw_late_minutes' => 5,
            'justified_minutes' => 0,
            'early_leave_minutes' => 0,
            'overtime_minutes' => 10,
            'status' => 'late',
            'is_manual' => false,
        ]);

        $transfer = EmployeeTransfer::query()->create([
            'employee_id' => $employee->id,
            'from_location_id' => $location->id,
            'to_location_id' => $location->id,
            'transferred_at' => '2026-04-06',
            'reason' => 'اختبار',
        ]);

        foreach ([
            '/admin/employees/create',
            "/admin/employees/{$employee->id}",
            "/admin/employees/{$employee->id}/edit",
            '/admin/departments/create',
            "/admin/departments/{$department->id}",
            "/admin/departments/{$department->id}/edit",
            '/admin/job-positions',
            '/admin/job-positions/create',
            "/admin/job-positions/{$position->id}",
            "/admin/job-positions/{$position->id}/edit",
            '/admin/schedules/create',
            "/admin/schedules/{$schedule->id}",
            "/admin/schedules/{$schedule->id}/edit",
            '/admin/shifts/create',
            "/admin/shifts/{$shift->id}/edit",
            '/admin/locations/create',
            "/admin/locations/{$location->id}",
            "/admin/locations/{$location->id}/edit",
            '/admin/leave-types/create',
            "/admin/leave-types/{$leaveType->id}",
            "/admin/leave-types/{$leaveType->id}/edit",
            '/admin/holidays/create',
            "/admin/holidays/{$holiday->id}",
            "/admin/holidays/{$holiday->id}/edit",
            '/admin/leave-balances/charge',
            "/admin/leave-balances/{$employee->id}",
            "/admin/leave-requests/{$leave->id}",
            "/admin/leave-requests/{$leave->id}/reject",
            "/admin/attendance/{$record->id}",
            "/admin/attendance/{$record->id}/justify",
            '/admin/users/create',
            "/admin/users/{$admin->id}",
            "/admin/users/{$admin->id}/edit",
            '/admin/transfers/create',
            "/admin/transfers/{$transfer->id}",
        ] as $uri) {
            $this->actingAs($admin)->get($uri)->assertOk();
        }
    }
}
