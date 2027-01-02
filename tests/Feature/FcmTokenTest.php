<?php

namespace Tests\Feature;

use App\Models\DeviceToken;
use App\Models\Employee;
use App\Models\User;
use App\Models\WorkLocation;
use App\Services\Notifications\PushSender;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class FcmTokenTest extends TestCase
{
    use RefreshDatabase;

    private Employee $employee;

    private User $user;

    private string $credentialPath;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow(Carbon::parse('2026-03-02 08:00:00'));
        $this->credentialPath = storage_path('app/private/fcm-service-account.json');
        File::delete($this->credentialPath);
        Cache::forget('fcm.access_token');
        config(['services.fcm.project_id' => null, 'services.fcm.service_account' => null]);

        $location = WorkLocation::query()->create([
            'code' => 'HQ',
            'name_ar' => 'المقر الرئيسي',
            'latitude' => 32.8872,
            'longitude' => 13.1913,
            'geofence_radius_m' => 100,
        ]);

        $this->user = User::factory()->create(['password' => bcrypt('secret123'), 'is_active' => true]);
        $this->employee = Employee::query()->create([
            'user_id' => $this->user->id,
            'employee_number' => 'EMP-6001',
            'full_name_ar' => 'موظف الإشعارات',
            'hire_date' => '2025-01-01',
            'work_location_id' => $location->id,
            'daily_hours' => 8,
        ]);
    }

    protected function tearDown(): void
    {
        File::delete($this->credentialPath);
        Cache::forget('fcm.access_token');
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_login_with_fcm_token_stores_the_device_token(): void
    {
        $this->postJson('/api/v1/auth/login', [
            'employee_number' => 'EMP-6001',
            'password' => 'secret123',
            'device_name' => 'Pixel 9',
            'fcm_token' => 'fcm-login-token-1',
            'platform' => 'android',
        ])->assertOk();

        $this->assertDatabaseHas('device_tokens', [
            'user_id' => $this->user->id,
            'token' => 'fcm-login-token-1',
            'platform' => 'android',
            'device_name' => 'Pixel 9',
        ]);

        $this->postJson('/api/v1/auth/login', [
            'employee_number' => 'EMP-6001',
            'password' => 'secret123',
            'fcm_token' => 'fcm-login-token-1',
        ])->assertOk();

        $this->assertSame(1, DeviceToken::query()->where('token', 'fcm-login-token-1')->count());
    }

    public function test_admin_can_store_fcm_service_account_and_sender_becomes_configured(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $admin = User::query()->where('email', 'admin@maggadit.ly')->firstOrFail();

        $account = [
            'type' => 'service_account',
            'project_id' => 'ly-maggadit-maggadit-hr',
            'client_email' => 'firebase-adminsdk@example.iam.gserviceaccount.com',
            'private_key' => "-----BEGIN PRIVATE KEY-----\ntest\n-----END PRIVATE KEY-----\n",
        ];

        $this->actingAs($admin)
            ->post(route('admin.notifications.fcm'), ['service_account' => json_encode($account)])
            ->assertRedirect()
            ->assertSessionHas('status');

        $this->assertFileExists($this->credentialPath);

        $sender = app(PushSender::class);
        $this->assertTrue($sender->configured());

        $this->actingAs($admin)
            ->get(route('admin.notifications.index'))
            ->assertOk()
            ->assertSee(__('مُهيّأ'));
    }

    public function test_invalid_service_account_is_rejected(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $admin = User::query()->where('email', 'admin@maggadit.ly')->firstOrFail();

        $this->actingAs($admin)
            ->post(route('admin.notifications.fcm'), ['service_account' => 'not-json'])
            ->assertSessionHasErrors('service_account');

        $this->assertFileDoesNotExist($this->credentialPath);
    }

    public function test_push_sender_is_not_configured_without_credentials(): void
    {
        $this->assertFalse(app(PushSender::class)->configured());
    }


    public function test_saved_service_account_can_send_an_external_fcm_message(): void
    {
        $key = openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
        openssl_pkey_export($key, $pem);

        File::ensureDirectoryExists(dirname($this->credentialPath));
        File::put($this->credentialPath, json_encode([
            'type' => 'service_account',
            'project_id' => 'ly-maggadit-maggadit-hr',
            'client_email' => 'firebase-adminsdk@example.iam.gserviceaccount.com',
            'private_key' => $pem,
        ]));

        Http::fake([
            'https://oauth2.googleapis.com/token' => Http::response(['access_token' => 'test-access-token']),
            'https://fcm.googleapis.com/*' => Http::response(['name' => 'projects/ly-maggadit-maggadit-hr/messages/1']),
        ]);

        $device = DeviceToken::query()->create([
            'user_id' => $this->user->id,
            'token' => 'stored-file-token',
            'platform' => 'android',
        ]);

        $accepted = app(PushSender::class)->send(collect([$device]), 'عنوان', 'نص', ['type' => 'leave', 'nested' => ['x']]);

        $this->assertSame(1, $accepted);
        Http::assertSent(fn ($request) => str_contains($request->url(), 'fcm.googleapis.com')
            && $request['message']['token'] === 'stored-file-token'
            && $request['message']['notification']['title'] === 'عنوان'
            && $request['message']['data']['type'] === 'leave'
            && ! array_key_exists('nested', $request['message']['data'])
            && $request['message']['android']['notification']['channel_id'] === PushSender::ANDROID_CHANNEL_ID);
    }

    public function test_non_admin_cannot_update_fcm_credentials(): void
    {
        $this->actingAs($this->user)
            ->post(route('admin.notifications.fcm'), ['service_account' => '{}'])
            ->assertForbidden();
    }
}
