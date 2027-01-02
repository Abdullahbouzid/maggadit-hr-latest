<?php

namespace Tests\Feature;

use App\DTOs\GeoPoint;
use App\Enums\AttendanceStatus;
use App\Exceptions\AttendanceException;
use App\Models\AttendancePermission;
use App\Models\AttendancePermissionType;
use App\Models\Employee;
use App\Models\User;
use App\Models\WorkLocation;
use App\Services\Attendance\AttendancePermissionService;
use App\Services\Attendance\AttendanceService;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class AttendancePermissionTest extends TestCase
{
    use RefreshDatabase;

    private Employee $employee;

    private User $admin;

    private AttendancePermissionType $lateType;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow(Carbon::parse('2026-03-02 08:00:00'));

        $this->seed(RolesAndPermissionsSeeder::class);

        foreach ([
            ['late-arrival', 'إذن تأخير صباحي', 'late_arrival', 180, 4],
            ['early-leave', 'إذن خروج مبكر', 'early_leave', 180, 4],
            ['mid-day', 'إذن خروج خلال الدوام', 'mid_day', 240, 6],
        ] as [$code, $name, $category, $maxMinutes, $maxPerMonth]) {
            AttendancePermissionType::query()->updateOrCreate(
                ['code' => $code],
                [
                    'name_ar' => $name,
                    'name_en' => $code,
                    'category' => $category,
                    'max_minutes_per_request' => $maxMinutes,
                    'max_per_month' => $maxPerMonth,
                    'is_active' => true,
                    'requires_approval' => true,
                    'counts_as_work' => true,
                ],
            );
        }

        $location = WorkLocation::query()->create([
            'code' => 'HQ',
            'name_ar' => 'المقر الرئيسي',
            'latitude' => 32.8872,
            'longitude' => 13.1913,
            'geofence_radius_m' => 100,
            'is_active' => true,
        ]);

        $user = User::factory()->create(['password' => bcrypt('secret123')]);

        $this->employee = Employee::query()->create([
            'user_id' => $user->id,
            'employee_number' => 'EMP-0001',
            'full_name_ar' => 'أحمد الاختبار',
            'hire_date' => '2025-01-01',
            'work_location_id' => $location->id,
            'daily_hours' => 8,
            'start_time' => '08:00',
            'end_time' => '16:00',
            'grace_minutes' => 15,
        ]);

        $this->admin = User::where('email', 'admin@maggadit.ly')->firstOrFail();
        $this->lateType = AttendancePermissionType::query()->where('code', 'late-arrival')->firstOrFail();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_admin_creates_a_pending_permission(): void
    {
        $this->actingAs($this->admin)->post('/admin/permissions', [
            'employee_id' => $this->employee->id,
            'attendance_permission_type_id' => $this->lateType->id,
            'work_date' => '2026-03-02',
            'from_time' => '08:00',
            'to_time' => '09:00',
            'reason' => 'مراجعة طبية',
        ])->assertRedirect();

        $permission = AttendancePermission::query()->firstOrFail();

        $this->assertSame('pending', $permission->status->value);
        $this->assertSame(60, $permission->minutes);
    }

    public function test_overlapping_permissions_are_rejected(): void
    {
        $service = app(AttendancePermissionService::class);

        $service->create($this->employee, [
            'attendance_permission_type_id' => $this->lateType->id,
            'work_date' => '2026-03-02',
            'from_time' => '08:00',
            'to_time' => '09:00',
        ], $this->admin);

        $this->expectException(\Illuminate\Validation\ValidationException::class);

        $service->create($this->employee, [
            'attendance_permission_type_id' => $this->lateType->id,
            'work_date' => '2026-03-02',
            'from_time' => '08:30',
            'to_time' => '09:30',
        ], $this->admin);
    }

    public function test_approving_a_late_permission_excuses_lateness(): void
    {
        $attendance = app(AttendanceService::class);
        $attendance->checkIn($this->employee, new GeoPoint(32.8872, 13.1913, 10.0, 'Test', '127.0.0.1'));

        Carbon::setTestNow(Carbon::parse('2026-03-02 16:00:00'));
        $record = $attendance->checkOut($this->employee, new GeoPoint(32.8872, 13.1913, 10.0, 'Test', '127.0.0.1'));

        $this->assertSame(AttendanceStatus::Present, $record->status);

        Carbon::setTestNow(Carbon::parse('2026-03-03 08:30:00'));
        $lateRecord = $attendance->checkIn($this->employee, new GeoPoint(32.8872, 13.1913, 10.0, 'Test', '127.0.0.1'));

        $this->assertSame(AttendanceStatus::Late, $lateRecord->status);
        $this->assertSame(15, $lateRecord->late_minutes);

        $permission = app(AttendancePermissionService::class)->create($this->employee, [
            'attendance_permission_type_id' => $this->lateType->id,
            'work_date' => '2026-03-03',
            'from_time' => '08:00',
            'to_time' => '08:20',
        ], $this->admin);

        app(AttendancePermissionService::class)->approve($permission, $this->admin);

        $lateRecord->refresh();

        $this->assertSame(0, $lateRecord->late_minutes);
        // The 20-minute permit only excuses the 15 minutes of lateness that remain after grace.
        $this->assertSame(15, (int) $lateRecord->raw_late_minutes);
        $this->assertSame(15, $lateRecord->permission_justified_minutes);
        $this->assertSame(AttendanceStatus::Present, $lateRecord->status);
        $this->assertNotNull($lateRecord->permissions()->first());
    }

    public function test_approving_an_early_leave_permission_clears_early_minutes(): void
    {
        $attendance = app(AttendanceService::class);
        $attendance->checkIn($this->employee, new GeoPoint(32.8872, 13.1913, 10.0, 'Test', '127.0.0.1'));

        Carbon::setTestNow(Carbon::parse('2026-03-02 15:00:00'));
        $record = $attendance->checkOut($this->employee, new GeoPoint(32.8872, 13.1913, 10.0, 'Test', '127.0.0.1'));

        $this->assertSame(60, $record->early_leave_minutes);

        $earlyType = AttendancePermissionType::query()->where('code', 'early-leave')->firstOrFail();

        $permission = app(AttendancePermissionService::class)->create($this->employee, [
            'attendance_permission_type_id' => $earlyType->id,
            'work_date' => '2026-03-02',
            'from_time' => '15:00',
            'to_time' => '16:00',
        ], $this->admin);

        app(AttendancePermissionService::class)->approve($permission, $this->admin);

        $record->refresh();

        $this->assertSame(0, $record->early_leave_minutes);
        $this->assertSame(60, $record->excused_early_minutes);
        $this->assertSame(60, $record->permission_minutes);
    }

    public function test_rejecting_a_permission_does_not_change_attendance(): void
    {
        $permission = app(AttendancePermissionService::class)->create($this->employee, [
            'attendance_permission_type_id' => $this->lateType->id,
            'work_date' => '2026-03-02',
            'from_time' => '08:00',
            'to_time' => '09:00',
        ], $this->admin);

        app(AttendancePermissionService::class)->reject($permission, $this->admin, 'غير مبرر');

        $this->assertSame('rejected', $permission->refresh()->status->value);
        $this->assertNull($permission->attendance_record_id);
    }

    public function test_api_allows_employee_to_request_and_cancel_a_permission(): void
    {
        $token = $this->postJson('/api/v1/auth/login', [
            'employee_number' => 'EMP-0001',
            'password' => 'secret123',
        ])->json('token');

        $created = $this->withToken($token)->postJson('/api/v1/permissions', [
            'attendance_permission_type_id' => $this->lateType->id,
            'work_date' => '2026-03-02',
            'from_time' => '08:00',
            'to_time' => '08:45',
            'reason' => 'موعد بنكي',
        ])->assertCreated()
            ->assertJsonPath('data.status', 'pending')
            ->assertJsonPath('data.minutes', 45)
            ->json('data');

        $this->withToken($token)->getJson('/api/v1/permissions')
            ->assertOk()
            ->assertJsonPath('data.0.id', $created['id']);

        $this->withToken($token)->postJson('/api/v1/permissions/'.$created['id'].'/cancel')
            ->assertOk()
            ->assertJsonPath('data.status', 'cancelled');
    }

    public function test_api_rejects_permission_with_too_many_minutes(): void
    {
        $token = $this->postJson('/api/v1/auth/login', [
            'employee_number' => 'EMP-0001',
            'password' => 'secret123',
        ])->json('token');

        $this->withToken($token)->postJson('/api/v1/permissions', [
            'attendance_permission_type_id' => $this->lateType->id,
            'work_date' => '2026-03-02',
            'from_time' => '08:00',
            'to_time' => '14:00',
        ])->assertStatus(422);
    }

    public function test_today_payload_lists_approved_permissions(): void
    {
        $permission = app(AttendancePermissionService::class)->create($this->employee, [
            'attendance_permission_type_id' => $this->lateType->id,
            'work_date' => '2026-03-02',
            'from_time' => '08:00',
            'to_time' => '09:00',
        ], $this->admin);

        app(AttendancePermissionService::class)->approve($permission, $this->admin);

        $token = $this->postJson('/api/v1/auth/login', [
            'employee_number' => 'EMP-0001',
            'password' => 'secret123',
        ])->json('token');

        $this->withToken($token)->getJson('/api/v1/attendance/today')
            ->assertOk()
            ->assertJsonPath('data.today_permissions.0.id', $permission->id)
            ->assertJsonPath('data.today_permissions.0.minutes', 60);
    }

    public function test_report_includes_permission_minutes(): void
    {
        $attendance = app(AttendanceService::class);
        $attendance->checkIn($this->employee, new GeoPoint(32.8872, 13.1913, 10.0, 'Test', '127.0.0.1'));

        Carbon::setTestNow(Carbon::parse('2026-03-02 15:00:00'));
        $attendance->checkOut($this->employee, new GeoPoint(32.8872, 13.1913, 10.0, 'Test', '127.0.0.1'));

        $earlyType = AttendancePermissionType::query()->where('code', 'early-leave')->firstOrFail();

        $permission = app(AttendancePermissionService::class)->create($this->employee, [
            'attendance_permission_type_id' => $earlyType->id,
            'work_date' => '2026-03-02',
            'from_time' => '15:00',
            'to_time' => '16:00',
        ], $this->admin);

        app(AttendancePermissionService::class)->approve($permission, $this->admin);

        $this->actingAs($this->admin)
            ->get('/admin/reports?from=2026-03-02&to=2026-03-02&with_permissions=1')
            ->assertOk()
            ->assertSee('أذونات');

        $csv = $this->actingAs($this->admin)
            ->get('/admin/reports/export?format=csv&from=2026-03-02&to=2026-03-02')
            ->assertOk()
            ->streamedContent();

        $this->assertStringContainsString('أذونات (د)', $csv);
    }

    public function test_permission_admin_pages_render(): void
    {
        $permission = app(AttendancePermissionService::class)->create($this->employee, [
            'attendance_permission_type_id' => $this->lateType->id,
            'work_date' => '2026-03-02',
            'from_time' => '08:00',
            'to_time' => '09:00',
        ], $this->admin);

        $this->actingAs($this->admin)->get('/admin/permissions')->assertOk();
        $this->actingAs($this->admin)->get('/admin/permissions/'.$permission->id)->assertOk();
        $this->actingAs($this->admin)->get('/admin/permission-types')->assertOk();
    }

    public function test_admin_can_manage_permission_types(): void
    {
        $this->actingAs($this->admin)->post('/admin/permission-types', [
            'code' => 'mid-day-break',
            'name_ar' => 'خروج خلال الدوام',
            'name_en' => 'Mid-day break',
            'category' => 'mid_day',
            'max_minutes_per_request' => 90,
            'max_per_month' => 2,
            'requires_approval' => 1,
            'counts_as_work' => 1,
            'is_active' => 1,
        ])->assertRedirect();

        $type = AttendancePermissionType::query()->where('code', 'mid-day-break')->firstOrFail();
        $this->assertSame(90, (int) $type->max_minutes_per_request);

        $this->actingAs($this->admin)->put('/admin/permission-types/'.$type->id, [
            'code' => 'mid-day-break',
            'name_ar' => 'خروج خلال الدوام',
            'name_en' => 'Mid-day break',
            'category' => 'mid_day',
            'max_minutes_per_request' => 60,
            'max_per_month' => 2,
            'requires_approval' => 1,
            'counts_as_work' => 1,
            'is_active' => 1,
        ])->assertRedirect();

        $this->assertSame(60, (int) $type->refresh()->max_minutes_per_request);

        $this->actingAs($this->admin)->delete('/admin/permission-types/'.$type->id)->assertRedirect();
        $this->assertDatabaseMissing('attendance_permission_types', ['id' => $type->id]);
    }

    public function test_permission_type_with_requests_cannot_be_deleted(): void
    {
        app(AttendancePermissionService::class)->create($this->employee, [
            'attendance_permission_type_id' => $this->lateType->id,
            'work_date' => '2026-03-02',
            'from_time' => '08:00',
            'to_time' => '09:00',
        ], $this->admin);

        $this->actingAs($this->admin)
            ->delete('/admin/permission-types/'.$this->lateType->id)
            ->assertRedirect()
            ->assertSessionHasErrors('type');

        $this->assertDatabaseHas('attendance_permission_types', ['id' => $this->lateType->id]);
    }

    public function test_low_gps_accuracy_is_rejected(): void
    {
        config(['hr.attendance.max_accuracy_m' => 50]);

        $this->expectException(AttendanceException::class);

        try {
            app(AttendanceService::class)->checkIn(
                $this->employee,
                new GeoPoint(32.8872, 13.1913, 250.0, 'Test', '127.0.0.1'),
            );
        } catch (AttendanceException $e) {
            $this->assertSame('low_accuracy', $e->reason);

            throw $e;
        }
    }
}
