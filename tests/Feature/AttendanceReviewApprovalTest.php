<?php

namespace Tests\Feature;

use App\Models\AttendanceEvent;
use App\Models\AttendanceRecord;
use App\Models\Employee;
use App\Models\User;
use App\Models\WorkLocation;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class AttendanceReviewApprovalTest extends TestCase
{
    use RefreshDatabase;

    private Employee $employee;

    private WorkLocation $location;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow(Carbon::parse('2026-03-02 08:20:00'));
        $this->seed(RolesAndPermissionsSeeder::class);

        $this->location = WorkLocation::query()->create([
            'code' => 'HQ',
            'name_ar' => 'المقر الرئيسي',
            'latitude' => 32.8872,
            'longitude' => 13.1913,
            'geofence_radius_m' => 100,
            'is_active' => true,
        ]);

        $user = User::factory()->create();
        $this->employee = Employee::query()->create([
            'user_id' => $user->id,
            'employee_number' => 'EMP-7001',
            'full_name_ar' => 'خالد المراجعة',
            'hire_date' => '2025-01-01',
            'work_location_id' => $this->location->id,
            'daily_hours' => 8,
            'start_time' => '08:00',
            'end_time' => '16:00',
            'grace_minutes' => 15,
        ]);

        $this->admin = User::factory()->create();
        $this->admin->assignRole('super_admin');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    private function rejectedEvent(string $type = 'check_in'): AttendanceEvent
    {
        return AttendanceEvent::query()->create([
            'employee_id' => $this->employee->id,
            'work_location_id' => $this->location->id,
            'type' => $type,
            'event_at' => Carbon::now(),
            'latitude' => 32.9200,
            'longitude' => 13.2500,
            'distance_m' => 680,
            'accuracy_m' => 12,
            'device' => 'Pixel 8',
            'result' => 'rejected',
            'rejection_reason' => 'outside_geofence',
        ]);
    }

    public function test_approving_a_rejected_attempt_creates_attendance_record(): void
    {
        $event = $this->rejectedEvent();

        $this->actingAs($this->admin)
            ->post(route('admin.attendance.review.approve', $event), [
                'reason' => 'تعطل GPS وتم التحقق من الحضور مع المشرف',
            ])
            ->assertRedirect(route('admin.attendance.review'))
            ->assertSessionHas('status');

        $event->refresh();
        $this->assertSame('approved', $event->result);
        $this->assertSame('تعطل GPS وتم التحقق من الحضور مع المشرف', $event->meta['approval_reason']);
        $this->assertNotNull($event->attendance_record_id);

        $record = AttendanceRecord::query()->findOrFail($event->attendance_record_id);
        $this->assertSame($this->employee->id, $record->employee_id);
        $this->assertSame('2026-03-02', $record->work_date->toDateString());
        $this->assertSame('08:20', $record->check_in_at->format('H:i'));
        $this->assertSame(680, $record->check_in_distance_m);
        $this->assertTrue((bool) $record->is_manual);
        $this->assertSame(5, $record->late_minutes);

        $this->assertDatabaseHas('attendance_adjustments', [
            'attendance_record_id' => $record->id,
            'adjusted_by' => $this->admin->id,
        ]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'attendance.review.approved']);
        $this->assertDatabaseHas('notifications', ['notifiable_id' => $this->employee->user_id]);
    }

    public function test_approval_requires_a_reason(): void
    {
        $event = $this->rejectedEvent();

        $this->actingAs($this->admin)
            ->post(route('admin.attendance.review.approve', $event), ['reason' => ''])
            ->assertSessionHasErrors('reason');

        $this->assertSame('rejected', $event->refresh()->result);
    }

    public function test_already_processed_attempt_cannot_be_approved_twice(): void
    {
        $event = $this->rejectedEvent();
        $event->forceFill(['result' => 'approved'])->save();

        $this->actingAs($this->admin)
            ->post(route('admin.attendance.review.approve', $event), ['reason' => 'محاولة مكررة'])
            ->assertSessionHasErrors('reason');
    }

    public function test_employee_without_permission_cannot_approve(): void
    {
        $event = $this->rejectedEvent();

        $employeeUser = $this->employee->user;
        $employeeUser->assignRole('employee');

        $this->actingAs($employeeUser)
            ->post(route('admin.attendance.review.approve', $event), ['reason' => 'محاولة غير مصرح بها'])
            ->assertForbidden();

        $this->assertSame('rejected', $event->refresh()->result);
    }

    public function test_review_page_renders_approval_controls(): void
    {
        $event = $this->rejectedEvent();

        $this->actingAs($this->admin)
            ->get(route('admin.attendance.review'))
            ->assertOk()
            ->assertSee(__('اعتماد المحاولة'))
            ->assertSee(route('admin.attendance.review.approve', $event), false);

        $this->actingAs($this->admin)
            ->get(route('admin.attendance.review', ['result' => 'approved']))
            ->assertOk()
            ->assertSee(__('المحاولات المعتمدة'));
    }
}
