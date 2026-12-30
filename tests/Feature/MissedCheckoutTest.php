<?php

namespace Tests\Feature;

use App\Enums\AttendanceStatus;
use App\Enums\MissedCheckoutStatus;
use App\Models\AttendanceRecord;
use App\Models\Employee;
use App\Models\MissedCheckoutRequest;
use App\Models\User;
use App\Models\WorkLocation;
use App\Services\Attendance\AttendanceService;
use App\Services\Attendance\MissedCheckoutService;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class MissedCheckoutTest extends TestCase
{
    use RefreshDatabase;

    private Employee $employee;

    private User $employeeUser;

    private WorkLocation $location;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow(Carbon::parse('2026-03-03 08:00:00'));
        $this->seed(RolesAndPermissionsSeeder::class);

        $this->location = WorkLocation::query()->create([
            'code' => 'HQ',
            'name_ar' => 'المقر الرئيسي',
            'latitude' => 32.8872,
            'longitude' => 13.1913,
            'geofence_radius_m' => 100,
            'is_active' => true,
        ]);

        $this->employeeUser = User::factory()->create(['password' => bcrypt('secret123')]);
        $this->employee = Employee::query()->create([
            'user_id' => $this->employeeUser->id,
            'employee_number' => 'EMP-9001',
            'full_name_ar' => 'أحمد الانصراف',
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

    private function openRecord(string $checkIn = '2026-03-02 08:00:00'): AttendanceRecord
    {
        return AttendanceRecord::query()->create([
            'employee_id' => $this->employee->id,
            'work_location_id' => $this->location->id,
            'work_date' => Carbon::parse($checkIn)->toDateString(),
            'check_in_at' => $checkIn,
            'scheduled_start_at' => Carbon::parse($checkIn)->copy()->setTime(8, 0),
            'scheduled_end_at' => Carbon::parse($checkIn)->copy()->setTime(16, 0),
            'status' => AttendanceStatus::Present,
        ]);
    }

    private function submit(array $overrides = [])
    {
        return $this->actingAs($this->employeeUser, 'sanctum')->postJson('/api/v1/attendance/missed-checkout', array_merge([
            'check_out_time' => '16:30',
            'reason' => 'نسيت تسجيل الانصراف عند المغادرة',
        ], $overrides));
    }

    public function test_today_endpoint_reports_the_unclosed_previous_day(): void
    {
        $record = $this->openRecord();

        $this->actingAs($this->employeeUser, 'sanctum')
            ->getJson('/api/v1/attendance/today')
            ->assertOk()
            ->assertJsonPath('data.pending_missed_checkout.record_id', $record->id)
            ->assertJsonPath('data.pending_missed_checkout.work_date', '2026-03-02')
            ->assertJsonPath('data.pending_missed_checkout.request', null);
    }

    public function test_employee_can_submit_a_missed_checkout_report(): void
    {
        $record = $this->openRecord();

        $this->submit(['record_id' => $record->id])
            ->assertCreated()
            ->assertJsonPath('data.status', 'pending');

        $claim = MissedCheckoutRequest::query()->firstOrFail();
        $this->assertSame($record->id, $claim->attendance_record_id);
        $this->assertSame('2026-03-02 16:30:00', $claim->claimed_check_out_at->toDateTimeString());
        $this->assertTrue($claim->isPending());

        $this->actingAs($this->employeeUser, 'sanctum')
            ->getJson('/api/v1/attendance/today')
            ->assertJsonPath('data.pending_missed_checkout.request.status', 'pending');
    }

    public function test_duplicate_pending_report_is_rejected(): void
    {
        $record = $this->openRecord();

        $this->submit(['record_id' => $record->id])->assertCreated();
        $this->submit(['record_id' => $record->id])->assertStatus(422);
    }

    public function test_rejected_report_can_be_resubmitted(): void
    {
        $record = $this->openRecord();
        $this->submit(['record_id' => $record->id])->assertCreated();

        $claim = MissedCheckoutRequest::query()->firstOrFail();
        app(MissedCheckoutService::class)->reject($claim, $this->admin, 'الوقت غير مطابق');

        $this->submit(['record_id' => $record->id, 'check_out_time' => '16:00'])->assertCreated();

        $claim->refresh();
        $this->assertTrue($claim->isPending());
        $this->assertSame('2026-03-02 16:00:00', $claim->claimed_check_out_at->toDateTimeString());
        $this->assertNull($claim->decided_by);
    }

    public function test_claim_time_cannot_be_in_the_future_for_a_night_shift(): void
    {
        $this->openRecord('2026-03-02 22:00:00');

        $this->submit(['check_out_time' => '09:00'])->assertStatus(422);
        $this->assertDatabaseCount('missed_checkout_requests', 0);
    }

    public function test_claim_requires_reason_and_valid_time_format(): void
    {
        $this->openRecord();

        $this->submit(['reason' => 'لا'])->assertStatus(422);
        $this->submit(['check_out_time' => '25:99'])->assertStatus(422);
        $this->assertDatabaseCount('missed_checkout_requests', 0);
    }

    public function test_employee_cannot_report_another_employees_record(): void
    {
        $other = User::factory()->create();
        $otherEmployee = Employee::query()->create([
            'user_id' => $other->id,
            'employee_number' => 'EMP-9002',
            'full_name_ar' => 'موظف آخر',
            'hire_date' => '2025-01-01',
            'work_location_id' => $this->location->id,
        ]);
        $foreign = AttendanceRecord::query()->create([
            'employee_id' => $otherEmployee->id,
            'work_location_id' => $this->location->id,
            'work_date' => '2026-03-02',
            'check_in_at' => '2026-03-02 08:00:00',
            'status' => AttendanceStatus::Present,
        ]);

        $this->submit(['record_id' => $foreign->id])->assertStatus(422);
        $this->assertDatabaseCount('missed_checkout_requests', 0);
    }

    public function test_check_in_is_blocked_while_yesterdays_punch_is_still_open(): void
    {
        $record = $this->openRecord('2026-03-02 22:00:00');

        $this->actingAs($this->employeeUser, 'sanctum')
            ->postJson('/api/v1/attendance/check-in', [
                'latitude' => 32.8874,
                'longitude' => 13.1915,
                'accuracy' => 8,
                'is_mock' => false,
            ])
            ->assertStatus(422)
            ->assertJsonPath('reason', 'missing_previous_checkout')
            ->assertJsonPath('context.record_id', $record->id)
            ->assertJsonPath('pending_missed_checkout.record_id', $record->id);
    }

    public function test_approver_confirming_the_time_completes_the_record(): void
    {
        $record = $this->openRecord();
        $this->submit(['record_id' => $record->id])->assertCreated();

        $claim = MissedCheckoutRequest::query()->firstOrFail();

        $this->actingAs($this->admin)
            ->post(route('admin.attendance.missed.approve', $claim), [
                'check_out_time' => '16:15',
                'decision_note' => 'تم التحقق مع المشرف المباشر',
            ])
            ->assertRedirect(route('admin.attendance.missed.index'));

        $record->refresh();
        $claim->refresh();

        $this->assertSame('2026-03-02 16:15:00', $record->check_out_at->toDateTimeString());
        $this->assertSame(495, $record->worked_minutes);
        $this->assertSame(AttendanceStatus::Present, $record->status);
        $this->assertTrue($record->is_manual);
        $this->assertSame(MissedCheckoutStatus::Approved, $claim->status);
        $this->assertSame($this->admin->id, $claim->decided_by);
        $this->assertSame('2026-03-02 16:15:00', $claim->approved_check_out_at->toDateTimeString());
        $this->assertDatabaseHas('attendance_adjustments', ['attendance_record_id' => $record->id]);
        $this->assertDatabaseHas('notifications', ['notifiable_id' => $this->employeeUser->id]);

        $this->actingAs($this->employeeUser, 'sanctum')
            ->getJson('/api/v1/attendance/today')
            ->assertJsonPath('data.pending_missed_checkout', null);
    }

    public function test_approver_can_correct_the_reported_time(): void
    {
        $record = $this->openRecord();
        $this->submit(['record_id' => $record->id, 'check_out_time' => '18:00'])->assertCreated();
        $claim = MissedCheckoutRequest::query()->firstOrFail();

        $this->actingAs($this->admin)
            ->post(route('admin.attendance.missed.approve', $claim), [
                'check_out_time' => '16:00',
                'decision_note' => 'تصحيح الوقت بحسب سجل البوابة',
            ])
            ->assertRedirect();

        $this->assertSame('2026-03-02 16:00:00', $record->refresh()->check_out_at->toDateTimeString());
        $this->assertSame(480, $record->worked_minutes);
    }

    public function test_rejecting_the_report_keeps_the_record_open(): void
    {
        $record = $this->openRecord();
        $this->submit(['record_id' => $record->id])->assertCreated();
        $claim = MissedCheckoutRequest::query()->firstOrFail();

        $this->actingAs($this->admin)
            ->post(route('admin.attendance.missed.reject', $claim), [
                'decision_note' => 'المبرر غير كافٍ',
            ])
            ->assertRedirect();

        $this->assertNull($record->refresh()->check_out_at);
        $this->assertSame(MissedCheckoutStatus::Rejected, $claim->refresh()->status);
        $this->assertSame('المبرر غير كافٍ', $claim->decision_note);
    }

    public function test_employee_cannot_open_the_admin_missed_checkout_screen(): void
    {
        $this->actingAs($this->employeeUser)
            ->get(route('admin.attendance.missed.index'))
            ->assertForbidden();
    }

    public function test_approver_sees_pending_reports_and_cannot_approve_twice(): void
    {
        $record = $this->openRecord();
        $this->submit(['record_id' => $record->id])->assertCreated();
        $claim = MissedCheckoutRequest::query()->firstOrFail();

        $this->actingAs($this->admin)
            ->get(route('admin.attendance.missed.index'))
            ->assertOk()
            ->assertSee('أحمد الانصراف')
            ->assertSee(__('اعتماد وقت الانصراف'));

        $service = app(MissedCheckoutService::class);
        $service->approve($claim, $this->admin, 'اعتماد أول');

        $this->expectException(\InvalidArgumentException::class);
        $service->approve($claim->refresh(), $this->admin, 'اعتماد ثانٍ');
    }

    public function test_an_open_punch_within_the_same_day_still_blocks_check_in(): void
    {
        $this->openRecord(Carbon::now()->setTime(6, 0)->toDateTimeString());

        $this->expectException(\App\Exceptions\AttendanceException::class);
        $this->expectExceptionMessage('لديك حضور مسجل دون انصراف');

        app(AttendanceService::class)->checkIn(
            $this->employee,
            new \App\DTOs\GeoPoint(32.8874, 13.1915, 10.0, 'phpunit', '127.0.0.1', false),
        );
    }
}
