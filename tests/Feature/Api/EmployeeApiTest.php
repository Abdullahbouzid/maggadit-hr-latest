<?php

namespace Tests\Feature\Api;

use App\Models\Employee;
use App\Models\LeaveRequest;
use App\Models\LeaveType;
use App\Models\User;
use App\Models\WorkLocation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class EmployeeApiTest extends TestCase
{
    use RefreshDatabase;

    private Employee $employee;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow(Carbon::parse('2026-03-02 08:00:00'));

        $location = WorkLocation::query()->create([
            'code' => 'HQ',
            'name_ar' => 'المقر الرئيسي',
            'city' => 'طرابلس',
            'address' => 'شارع الجمهورية',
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

        LeaveType::query()->create([
            'code' => 'annual',
            'name_ar' => 'إجازة سنوية',
            'annual_days' => 20,
            'deducts_balance' => true,
        ]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_login_returns_token(): void
    {
        $this->postJson('/api/v1/auth/login', [
            'employee_number' => 'EMP-0001',
            'password' => 'secret123',
            'device_name' => 'phpunit',
        ])
            ->assertOk()
            ->assertJsonPath('employee.employee_number', 'EMP-0001')
            ->assertJsonStructure(['token', 'employee' => ['id', 'name', 'work_location']]);
    }

    public function test_login_stamps_last_login_at(): void
    {
        $this->postJson('/api/v1/auth/login', [
            'employee_number' => 'EMP-0001',
            'password' => 'secret123',
        ])->assertOk();

        $this->assertNotNull($this->employee->user->fresh()->last_login_at);
    }

    public function test_inactive_login_account_is_rejected(): void
    {
        $this->employee->user->forceFill(['is_active' => false])->save();

        $this->postJson('/api/v1/auth/login', [
            'employee_number' => 'EMP-0001',
            'password' => 'secret123',
        ])->assertStatus(403);
    }

    public function test_login_fails_with_wrong_password(): void
    {
        $this->postJson('/api/v1/auth/login', [
            'employee_number' => 'EMP-0001',
            'password' => 'wrong',
        ])->assertStatus(401);
    }

    public function test_guest_cannot_access_protected_endpoints(): void
    {
        $this->getJson('/api/v1/dashboard')->assertStatus(401);
    }

    public function test_employee_can_check_in_and_out_via_api(): void
    {
        $token = $this->login();

        $this->withToken($token)->postJson('/api/v1/attendance/check-in', [
            'latitude' => 32.8872,
            'longitude' => 13.1913,
            'accuracy' => 8,
            'device' => 'Pixel 8',
        ])
            ->assertCreated()
            ->assertJsonPath('data.status', 'present');

        Carbon::setTestNow(Carbon::parse('2026-03-02 16:00:00'));

        $this->withToken($token)->postJson('/api/v1/attendance/check-out', [
            'latitude' => 32.8872,
            'longitude' => 13.1913,
        ])
            ->assertOk()
            ->assertJsonPath('data.worked_minutes', 480);
    }

    public function test_open_check_in_message_follows_accept_language(): void
    {
        $token = $this->login();

        $this->withToken($token)->postJson('/api/v1/attendance/check-in', [
            'latitude' => 32.8872,
            'longitude' => 13.1913,
        ])->assertCreated();

        $this->withToken($token)
            ->withHeader('Accept-Language', 'en')
            ->postJson('/api/v1/attendance/check-in', [
                'latitude' => 32.8872,
                'longitude' => 13.1913,
            ])
            ->assertStatus(422)
            ->assertJsonPath('reason', 'already_checked_in')
            ->assertJsonPath('message', 'You have an open check-in. Check out first.');

        $this->withToken($token)
            ->withHeader('Accept-Language', 'ar')
            ->postJson('/api/v1/attendance/check-in', [
                'latitude' => 32.8872,
                'longitude' => 13.1913,
            ])
            ->assertStatus(422)
            ->assertJsonPath('message', 'لديك حضور مسجل دون انصراف. يجب تسجيل الانصراف أولاً.');
    }

    public function test_check_in_outside_geofence_returns_422(): void
    {
        $token = $this->login();

        $this->withToken($token)->postJson('/api/v1/attendance/check-in', [
            'latitude' => 32.9200,
            'longitude' => 13.2500,
        ])
            ->assertStatus(422)
            ->assertJsonPath('reason', 'outside_geofence');
    }

    public function test_employee_can_submit_leave_request(): void
    {
        $token = $this->login();
        $type = LeaveType::query()->firstOrFail();

        $this->withToken($token)->postJson('/api/v1/leaves', [
            'leave_type_id' => $type->id,
            'start_date' => '2026-03-09',
            'end_date' => '2026-03-10',
            'reason' => 'سفر عائلي',
        ])
            ->assertCreated()
            ->assertJsonPath('data.status', 'pending');

        $this->withToken($token)->getJson('/api/v1/leaves/balances')
            ->assertOk()
            ->assertJsonPath('data.0.balance_days', 20);
    }

    public function test_today_payload_includes_site_address_and_schedule(): void
    {
        $token = $this->login();

        $this->withToken($token)->getJson('/api/v1/attendance/today')
            ->assertOk()
            ->assertJsonPath('data.work_location.city', 'طرابلس')
            ->assertJsonPath('data.work_location.address', 'شارع الجمهورية')
            ->assertJsonPath('data.work_locations.0.city', 'طرابلس')
            ->assertJsonPath('data.schedule.start_time', '08:00')
            ->assertJsonPath('data.schedule.end_time', '16:00')
            ->assertJsonPath('data.schedule.grace_minutes', 15);
    }

    public function test_leave_payload_exposes_approval_chain_and_rejection_reason(): void
    {
        $token = $this->login();
        $type = LeaveType::query()->firstOrFail();

        $created = $this->withToken($token)->postJson('/api/v1/leaves', [
            'leave_type_id' => $type->id,
            'start_date' => '2026-03-09',
            'end_date' => '2026-03-10',
            'reason' => 'سفر عائلي',
        ])
            ->assertCreated()
            ->assertJsonPath('data.status', 'pending')
            ->assertJsonPath('data.can_cancel', true)
            ->assertJsonPath('data.has_attachment', false);

        $leave = LeaveRequest::query()->findOrFail($created->json('data.id'));
        $reviewer = User::factory()->create(['name' => 'سارة المهدي']);

        $leave->update([
            'status' => 'rejected',
            'decided_by' => $reviewer->id,
            'decided_at' => now(),
            'decision_notes' => 'تداخل مع فترة إغلاق المخزن',
        ]);
        $leave->approvals()->update([
            'approver_id' => $reviewer->id,
            'status' => 'rejected',
            'notes' => 'تداخل مع فترة إغلاق المخزن',
            'acted_at' => now(),
        ]);

        $this->withToken($token)->getJson('/api/v1/leaves')
            ->assertOk()
            ->assertJsonPath('data.0.status', 'rejected')
            ->assertJsonPath('data.0.decision_notes', 'تداخل مع فترة إغلاق المخزن')
            ->assertJsonPath('data.0.decided_by_name', 'سارة المهدي')
            ->assertJsonPath('data.0.can_cancel', false)
            ->assertJsonPath('data.0.approvals.0.status', 'rejected')
            ->assertJsonPath('data.0.approvals.0.approver_name', 'سارة المهدي')
            ->assertJsonPath('data.0.approvals.0.notes', 'تداخل مع فترة إغلاق المخزن');
    }

    private function login(): string
    {
        return $this->postJson('/api/v1/auth/login', [
            'employee_number' => 'EMP-0001',
            'password' => 'secret123',
        ])->json('token');
    }
}
