<?php

namespace Tests\Feature;

use App\Enums\AttendanceStatus;
use App\Enums\LeaveTransactionType;
use App\Models\AttendanceRecord;
use App\Models\Department;
use App\Models\DeviceToken;
use App\Models\Employee;
use App\Models\EmployeeLeaveBalance;
use App\Models\LeaveAnnouncement;
use App\Models\LeaveBalanceTransaction;
use App\Models\LeaveType;
use App\Models\User;
use App\Services\Leave\LeaveAnnouncementService;
use App\Services\Notifications\PushSender;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class LeaveAnnouncementTest extends TestCase
{
    use RefreshDatabase;

    private Department $production;

    private Employee $first;

    private Employee $second;

    private Employee $outsider;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow(Carbon::parse('2026-03-02 08:00:00'));
        $this->seed(RolesAndPermissionsSeeder::class);

        $this->production = Department::query()->create(['code' => 'PRD', 'name_ar' => 'الإنتاج', 'is_active' => true]);
        $other = Department::query()->create(['code' => 'FIN', 'name_ar' => 'المالية', 'is_active' => true]);

        $this->first = Employee::query()->create([
            'employee_number' => 'EMP-9001',
            'full_name_ar' => 'أحمد الإنتاج',
            'hire_date' => '2025-01-01',
            'department_id' => $this->production->id,
            'daily_hours' => 8,
        ]);

        $this->second = Employee::query()->create([
            'employee_number' => 'EMP-9002',
            'full_name_ar' => 'سارة الإنتاج',
            'hire_date' => '2025-01-01',
            'department_id' => $this->production->id,
            'daily_hours' => 8,
        ]);

        $this->outsider = Employee::query()->create([
            'employee_number' => 'EMP-9003',
            'full_name_ar' => 'منى المالية',
            'hire_date' => '2025-01-01',
            'department_id' => $other->id,
            'daily_hours' => 8,
        ]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    private function announcement(array $attributes = []): LeaveAnnouncement
    {
        $announcement = LeaveAnnouncement::query()->create([
            'title_ar' => 'إجازة عيد',
            'start_date' => '2026-03-02',
            'end_date' => '2026-03-03',
            'target_type' => LeaveAnnouncement::TARGET_DEPARTMENTS,
            'marks_attendance' => true,
            'notify_employees' => true,
            ...$attributes,
        ]);

        $announcement->departments()->sync([$this->production->id]);

        return $announcement;
    }

    public function test_announcement_marks_attendance_as_leave_for_target_department_only(): void
    {
        $announcement = $this->announcement();

        $result = app(LeaveAnnouncementService::class)->apply($announcement);

        $this->assertSame(4, $result['created']);
        $this->assertSame(2, $result['employees']);

        $record = AttendanceRecord::query()
            ->where('employee_id', $this->first->id)
            ->whereDate('work_date', '2026-03-02')
            ->firstOrFail();

        $this->assertSame(AttendanceStatus::Leave, $record->status);
        $this->assertSame($announcement->id, $record->leave_announcement_id);

        $this->assertFalse(
            AttendanceRecord::query()->where('employee_id', $this->outsider->id)->exists(),
            'Employees outside the targeted department must not be marked.',
        );

        $this->assertNotNull($announcement->fresh()->applied_at);
        $this->assertSame(4, $announcement->fresh()->records_count);
    }

    public function test_holiday_announcement_uses_holiday_status(): void
    {
        $announcement = $this->announcement(['as_holiday' => true, 'end_date' => '2026-03-02']);

        app(LeaveAnnouncementService::class)->apply($announcement);

        $this->assertSame(
            AttendanceStatus::Holiday,
            AttendanceRecord::query()->where('employee_id', $this->first->id)->firstOrFail()->status,
        );
    }

    public function test_existing_attendance_is_not_overwritten(): void
    {
        AttendanceRecord::query()->create([
            'employee_id' => $this->first->id,
            'work_date' => '2026-03-02',
            'check_in_at' => '2026-03-02 08:05:00',
            'status' => AttendanceStatus::Present,
        ]);

        $result = app(LeaveAnnouncementService::class)->apply($this->announcement());

        $this->assertSame(3, $result['created']);
        $this->assertSame(1, $result['skipped']);
        $this->assertSame(
            AttendanceStatus::Present,
            AttendanceRecord::query()->where('employee_id', $this->first->id)->whereDate('work_date', '2026-03-02')->firstOrFail()->status,
        );
    }

    public function test_targeted_employee_receives_a_notification(): void
    {
        $user = User::query()->create([
            'name' => 'أحمد الإنتاج',
            'email' => 'ahmed@example.test',
            'password' => bcrypt('password'),
        ]);
        $this->first->update(['user_id' => $user->id]);

        app(LeaveAnnouncementService::class)->apply($this->announcement());

        $notification = $user->notifications()->firstOrFail();

        $this->assertSame('announcement', $notification->data['type']);
        $this->assertSame('إجازة عيد', $notification->data['title']);
    }

    public function test_revert_removes_generated_records(): void
    {
        $announcement = $this->announcement();
        $service = app(LeaveAnnouncementService::class);
        $service->apply($announcement);

        $deleted = $service->revert($announcement);

        $this->assertSame(4, $deleted);
        $this->assertFalse(AttendanceRecord::query()->where('leave_announcement_id', $announcement->id)->exists());
        $this->assertNull($announcement->fresh()->applied_at);
    }

    public function test_balance_is_deducted_when_requested(): void
    {
        $type = LeaveType::query()->create([
            'code' => 'annual',
            'name_ar' => 'إجازة سنوية',
            'annual_days' => 20,
            'deducts_balance' => true,
            'requires_approval' => false,
        ]);

        $announcement = $this->announcement([
            'leave_type_id' => $type->id,
            'deducts_balance' => true,
            'end_date' => '2026-03-02',
            'target_type' => LeaveAnnouncement::TARGET_EMPLOYEES,
        ]);
        $announcement->employees()->sync([$this->first->id]);

        $result = app(LeaveAnnouncementService::class)->apply($announcement);

        $this->assertSame(1, $result['deductions']);

        $balance = EmployeeLeaveBalance::query()
            ->where('employee_id', $this->first->id)
            ->where('leave_type_id', $type->id)
            ->firstOrFail();
        $this->assertSame(19 * 8 * 60, $balance->balance_minutes);
    }

    public function test_reapplying_announcement_is_idempotent_and_never_double_deducts(): void
    {
        $type = LeaveType::query()->create([
            'code' => 'annual',
            'name_ar' => 'إجازة سنوية',
            'annual_days' => 20,
            'deducts_balance' => true,
            'requires_approval' => false,
        ]);

        $announcement = $this->announcement([
            'leave_type_id' => $type->id,
            'deducts_balance' => true,
            'as_holiday' => true,
            'end_date' => '2026-03-02',
            'target_type' => LeaveAnnouncement::TARGET_EMPLOYEES,
        ]);
        $announcement->employees()->sync([$this->first->id]);

        $service = app(LeaveAnnouncementService::class);
        $first = $service->apply($announcement);
        $second = $service->apply($announcement);

        $this->assertSame(1, $first['created']);
        $this->assertSame(1, $first['deductions']);
        $this->assertSame(0, $second['created']);
        $this->assertSame(1, $second['skipped']);
        $this->assertSame(0, $second['deductions']);
        $this->assertSame(1, AttendanceRecord::query()->where('employee_id', $this->first->id)->count());
        $this->assertSame(
            1,
            LeaveBalanceTransaction::query()
                ->where('employee_id', $this->first->id)
                ->where('type', LeaveTransactionType::Deduct)
                ->count(),
        );

        $balance = EmployeeLeaveBalance::query()
            ->where('employee_id', $this->first->id)
            ->where('leave_type_id', $type->id)
            ->firstOrFail();
        $this->assertSame(19 * 8 * 60, $balance->balance_minutes);
    }

    public function test_soft_deleted_attendance_row_does_not_block_or_duplicate_apply(): void
    {
        $record = AttendanceRecord::query()->create([
            'employee_id' => $this->first->id,
            'work_date' => '2026-03-02',
            'check_in_at' => '2026-03-02 08:05:00',
            'status' => AttendanceStatus::Present,
        ]);
        $record->delete();

        $result = app(LeaveAnnouncementService::class)->apply($this->announcement());

        $this->assertSame(3, $result['created']);
        $this->assertSame(1, $result['skipped']);
        $this->assertSame(1, AttendanceRecord::query()->whereDate('work_date', '2026-03-02')->count());
        $this->assertSame(3, AttendanceRecord::query()->count());
        $this->assertSame(4, AttendanceRecord::withTrashed()->count());
        $this->assertTrue($record->fresh()->trashed());
    }

    public function test_api_returns_announcements_for_the_employee(): void
    {
        $this->announcement(['end_date' => '2026-03-02']);

        $user = User::query()->create([
            'name' => 'أحمد الإنتاج',
            'email' => 'ahmed.api@example.test',
            'password' => bcrypt('password'),
        ]);
        $this->first->update(['user_id' => $user->id]);

        Sanctum::actingAs($user);

        $this->getJson('/api/v1/announcements')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.title', 'إجازة عيد');

        $outsiderUser = User::query()->create([
            'name' => 'منى المالية',
            'email' => 'mona.api@example.test',
            'password' => bcrypt('password'),
        ]);
        $this->outsider->update(['user_id' => $outsiderUser->id]);

        Sanctum::actingAs($outsiderUser);

        $this->getJson('/api/v1/announcements')->assertOk()->assertJsonCount(0, 'data');
    }

    public function test_admin_pages_render_and_respect_permissions(): void
    {
        $admin = User::where('email', 'admin@maggadit.ly')->firstOrFail();
        $announcement = $this->announcement();

        $this->actingAs($admin)->get('/admin/announcements')->assertOk()->assertSee('إعلانات الإجازات');
        $this->actingAs($admin)->get('/admin/announcements/create')->assertOk()->assertSee('الفئة المستهدفة');
        $this->actingAs($admin)->get("/admin/announcements/{$announcement->id}")->assertOk();

        $employeeUser = User::query()->create([
            'name' => 'موظف',
            'email' => 'employee@example.test',
            'password' => bcrypt('password'),
        ]);
        $employeeUser->assignRole('employee');

        $this->actingAs($employeeUser)->get('/admin/announcements')->assertOk();
        $this->actingAs($employeeUser)->get('/admin/announcements/create')->assertForbidden();
    }

    public function test_creating_an_announcement_from_the_panel_marks_attendance(): void
    {
        $admin = User::where('email', 'admin@maggadit.ly')->firstOrFail();

        $this->actingAs($admin)->post('/admin/announcements', [
            'title_ar' => 'إجازة رسمية',
            'start_date' => '2026-03-02',
            'end_date' => '2026-03-02',
            'target_type' => LeaveAnnouncement::TARGET_DEPARTMENTS,
            'departments' => [$this->production->id],
            'marks_attendance' => 1,
            'notify_employees' => 1,
        ])->assertRedirect();

        $announcement = LeaveAnnouncement::query()->firstOrFail();

        $this->assertSame(2, $announcement->records_count);
        $this->assertSame(2, AttendanceRecord::query()->where('leave_announcement_id', $announcement->id)->count());
    }

    public function test_publishing_an_announcement_notifies_targets_even_without_attendance(): void
    {
        $admin = User::where('email', 'admin@maggadit.ly')->firstOrFail();
        $user = User::query()->create([
            'name' => 'أحمد الإنتاج',
            'email' => 'ahmed.notify@example.test',
            'password' => bcrypt('password'),
        ]);
        $this->first->update(['user_id' => $user->id]);

        $outsiderUser = User::query()->create([
            'name' => 'منى المالية',
            'email' => 'mona.notify@example.test',
            'password' => bcrypt('password'),
        ]);
        $this->outsider->update(['user_id' => $outsiderUser->id]);

        $this->actingAs($admin)->post('/admin/announcements', [
            'title_ar' => 'إعلان عام',
            'body_ar' => 'اجتماع عام يوم الخميس',
            'start_date' => '2026-03-02',
            'end_date' => '2026-03-02',
            'target_type' => LeaveAnnouncement::TARGET_DEPARTMENTS,
            'departments' => [$this->production->id],
            'marks_attendance' => 0,
            'notify_employees' => 1,
        ])->assertRedirect();

        $announcement = LeaveAnnouncement::query()->firstOrFail();

        $this->assertNotNull($announcement->notified_at);
        $this->assertSame(1, $user->notifications()->count());
        $this->assertDatabaseHas('notifications', [
            'notifiable_id' => $user->id,
            'type' => 'announcement',
        ]);
        $this->assertDatabaseMissing('notifications', ['notifiable_id' => $outsiderUser->id]);
        $this->assertDatabaseCount('attendance_records', 0);

        // Publishing again (apply) must not duplicate the notification.
        app(LeaveAnnouncementService::class)->apply($announcement);
        $this->assertSame(1, $user->notifications()->count());
    }

    public function test_announcement_is_pushed_externally_with_sound(): void
    {
        config([
            'services.fcm.project_id' => 'maggadit-hr',
            'services.fcm.service_account' => [
                'type' => 'service_account',
                'project_id' => 'maggadit-hr',
                'client_email' => 'push@maggadit-hr.iam.gserviceaccount.com',
                'private_key' => $this->privateKey(),
            ],
        ]);

        $user = User::query()->create([
            'name' => 'أحمد الإنتاج',
            'email' => 'ahmed.push@example.test',
            'password' => bcrypt('password'),
        ]);
        $this->first->update(['user_id' => $user->id]);

        DeviceToken::query()->create([
            'user_id' => $user->id,
            'token' => 'announcement-device',
            'platform' => 'android',
        ]);

        Http::fake([
            'https://oauth2.googleapis.com/token' => Http::response(['access_token' => 'ya29.test', 'expires_in' => 3600]),
            'https://fcm.googleapis.com/*' => Http::response(['name' => 'projects/maggadit-hr/messages/9']),
        ]);

        $announcement = $this->announcement([
            'target_type' => LeaveAnnouncement::TARGET_EMPLOYEES,
            'end_date' => '2026-03-02',
        ]);
        $announcement->employees()->sync([$this->first->id]);

        app(LeaveAnnouncementService::class)->apply($announcement);

        Http::assertSent(function ($request) {
            if (! str_contains($request->url(), 'fcm.googleapis.com')) {
                return false;
            }

            $message = $request['message'];

            return $message['token'] === 'announcement-device'
                && $message['data']['type'] === 'announcement'
                && $message['android']['notification']['channel_id'] === PushSender::ANDROID_CHANNEL_ID
                && $message['android']['notification']['sound'] === 'default'
                && $message['apns']['payload']['aps']['sound'] === 'default';
        });
    }

    private function privateKey(): string
    {
        $key = openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
        openssl_pkey_export($key, $private);

        return $private;
    }
}
