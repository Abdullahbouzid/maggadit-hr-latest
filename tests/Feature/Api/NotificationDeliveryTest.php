<?php

namespace Tests\Feature\Api;

use App\Models\DeviceToken;
use App\Models\Employee;
use App\Models\User;
use App\Models\WorkLocation;
use App\Services\Notifications\NotificationService;
use App\Services\Notifications\PushSender;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class NotificationDeliveryTest extends TestCase
{
    use RefreshDatabase;

    private Employee $employee;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow(Carbon::parse('2026-03-02 08:05:00'));

        $location = WorkLocation::query()->create([
            'code' => 'HQ',
            'name_ar' => 'المقر الرئيسي',
            'latitude' => 32.8872,
            'longitude' => 13.1913,
            'geofence_radius_m' => 100,
            'is_active' => true,
        ]);

        $this->user = User::factory()->create();
        $this->employee = Employee::query()->create([
            'user_id' => $this->user->id,
            'employee_number' => 'EMP-5001',
            'full_name_ar' => 'هدى الإشعارات',
            'hire_date' => '2025-01-01',
            'work_location_id' => $location->id,
            'daily_hours' => 8,
            'start_time' => '08:00',
            'end_time' => '16:00',
            'grace_minutes' => 15,
        ]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_device_token_can_be_registered_and_removed(): void
    {
        Sanctum::actingAs($this->user);

        $this->postJson('/api/v1/device-tokens', [
            'token' => 'fcm-token-abc',
            'platform' => 'android',
            'device_name' => 'Pixel 8',
        ])->assertOk();

        $this->assertDatabaseHas('device_tokens', [
            'user_id' => $this->user->id,
            'token' => 'fcm-token-abc',
        ]);

        $this->deleteJson('/api/v1/device-tokens', ['token' => 'fcm-token-abc'])->assertOk();

        $this->assertDatabaseMissing('device_tokens', ['token' => 'fcm-token-abc']);
    }

    public function test_notifications_are_visible_to_the_employee_through_the_api(): void
    {
        Sanctum::actingAs($this->user);

        app(NotificationService::class)->send($this->employee, 'عنوان تجريبي', 'نص الإشعار', 'info');

        $this->getJson('/api/v1/notifications')
            ->assertOk()
            ->assertJsonPath('data.0.title', 'عنوان تجريبي')
            ->assertJsonPath('data.0.body', 'نص الإشعار')
            ->assertJsonPath('meta.unread', 1);

        $this->postJson('/api/v1/notifications/read-all')->assertOk();

        $this->getJson('/api/v1/notifications')->assertJsonPath('meta.unread', 0);
    }

    public function test_check_in_creates_an_in_app_notification_for_the_employee(): void
    {
        Sanctum::actingAs($this->user);

        $this->postJson('/api/v1/attendance/check-in', [
            'latitude' => 32.8872,
            'longitude' => 13.1913,
            'accuracy' => 6,
            'device' => 'Pixel 8',
        ])->assertCreated();

        $this->getJson('/api/v1/notifications')
            ->assertOk()
            ->assertJsonPath('data.0.type', 'attendance');

        $this->assertDatabaseCount('notifications', 1);
    }

    public function test_push_is_sent_to_registered_devices_when_fcm_is_configured(): void
    {
        config([
            'services.fcm.project_id' => 'maggadit-hr',
            'services.fcm.service_account' => $this->serviceAccount(),
        ]);

        DeviceToken::query()->create([
            'user_id' => $this->user->id,
            'token' => 'device-token-1',
            'platform' => 'android',
        ]);

        Http::fake([
            'https://oauth2.googleapis.com/token' => Http::response(['access_token' => 'ya29.test', 'expires_in' => 3600]),
            'https://fcm.googleapis.com/*' => Http::response(['name' => 'projects/maggadit-hr/messages/1']),
        ]);

        app(NotificationService::class)->send($this->employee, 'إشعار خارجي', 'وصل إلى الجهاز', 'attendance');

        Http::assertSent(function ($request) {
            if (! str_contains($request->url(), 'fcm.googleapis.com')) {
                return false;
            }

            return $request['message']['token'] === 'device-token-1'
                && $request['message']['notification']['title'] === 'إشعار خارجي'
                && $request['message']['data']['type'] === 'attendance';
        });
    }

    public function test_unregistered_device_tokens_are_pruned(): void
    {
        config([
            'services.fcm.project_id' => 'maggadit-hr',
            'services.fcm.service_account' => $this->serviceAccount(),
        ]);

        $token = DeviceToken::query()->create([
            'user_id' => $this->user->id,
            'token' => 'dead-token',
            'platform' => 'android',
        ]);

        Http::fake([
            'https://oauth2.googleapis.com/token' => Http::response(['access_token' => 'ya29.test']),
            'https://fcm.googleapis.com/*' => Http::response([
                'error' => [
                    'status' => 'NOT_FOUND',
                    'details' => [['errorCode' => 'UNREGISTERED']],
                ],
            ], 404),
        ]);

        app(NotificationService::class)->send($this->employee, 'إشعار', 'نص', 'info');

        $this->assertDatabaseMissing('device_tokens', ['id' => $token->id]);
    }

    public function test_push_is_skipped_without_credentials_but_in_app_notification_is_kept(): void
    {
        config(['services.fcm.project_id' => null, 'services.fcm.service_account' => null]);

        DeviceToken::query()->create([
            'user_id' => $this->user->id,
            'token' => 'device-token-2',
            'platform' => 'android',
        ]);

        Http::fake();

        app(NotificationService::class)->send($this->employee, 'بدون مفاتيح', 'يبقى داخل التطبيق', 'info');

        Http::assertNothingSent();
        $this->assertDatabaseCount('notifications', 1);
    }

    public function test_push_payload_uses_lock_screen_channel_and_sound(): void
    {
        config([
            'services.fcm.project_id' => 'maggadit-hr',
            'services.fcm.service_account' => $this->serviceAccount(),
        ]);

        DeviceToken::query()->create([
            'user_id' => $this->user->id,
            'token' => 'device-token-lock',
            'platform' => 'android',
        ]);

        Http::fake([
            'https://oauth2.googleapis.com/token' => Http::response(['access_token' => 'ya29.test', 'expires_in' => 3600]),
            'https://fcm.googleapis.com/*' => Http::response(['name' => 'projects/maggadit-hr/messages/2']),
        ]);

        app(NotificationService::class)->send($this->employee, 'إشعار خارجي', 'وصل إلى الجهاز', 'attendance');

        Http::assertSent(function ($request) {
            if (! str_contains($request->url(), 'fcm.googleapis.com')) {
                return false;
            }

            $android = $request['message']['android'];
            $apns = $request['message']['apns'];

            return $android['notification']['channel_id'] === PushSender::ANDROID_CHANNEL_ID
                && $android['notification']['visibility'] === 'PUBLIC'
                && $android['notification']['sound'] === 'default'
                && $apns['payload']['aps']['sound'] === 'default'
                && $apns['payload']['aps']['interruption-level'] === 'time-sensitive';
        });
    }

    /**
     * @return array<string, string>
     */
    private function serviceAccount(): array
    {
        $key = openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
        openssl_pkey_export($key, $privateKey);

        return [
            'type' => 'service_account',
            'project_id' => 'maggadit-hr',
            'client_email' => 'push@maggadit-hr.iam.gserviceaccount.com',
            'private_key' => $privateKey,
        ];
    }
}
