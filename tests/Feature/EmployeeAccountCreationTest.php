<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\Employee;
use App\Models\JobPosition;
use App\Models\User;
use App\Models\WorkLocation;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EmployeeAccountCreationTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolesAndPermissionsSeeder::class);
        $this->admin = User::query()->where('email', 'admin@maggadit.ly')->firstOrFail();
    }

    private function payload(array $overrides = []): array
    {
        $location = WorkLocation::query()->firstOrCreate(['code' => 'HQ'], [
            'name_ar' => 'المقر الرئيسي',
            'latitude' => 32.8872,
            'longitude' => 13.1913,
            'geofence_radius_m' => 100,
            'is_active' => true,
        ]);

        return array_merge([
            'employee_number' => 'EMP-9001',
            'full_name_ar' => 'موظف جديد',
            'email' => 'new.hire@maggadit.ly',
            'phone' => '0910000000',
            'department_id' => Department::query()->value('id'),
            'job_position_id' => JobPosition::query()->value('id'),
            'employment_type' => 'full_time',
            'status' => 'active',
            'hire_date' => '2026-01-01',
            'work_locations' => [$location->id],
            'primary_location_id' => $location->id,
            'locations_submitted' => '1',
            'create_account' => '1',
            'account_email' => 'new.hire@maggadit.ly',
            'account_password' => 'SecretPass123',
            'account_role' => 'employee',
        ], $overrides);
    }

    public function test_creating_an_employee_also_creates_the_app_login(): void
    {
        $response = $this->actingAs($this->admin)
            ->post(route('admin.employees.store'), $this->payload());

        $employee = Employee::query()->where('employee_number', 'EMP-9001')->firstOrFail();
        $response->assertRedirect(route('admin.employees.show', $employee));

        $user = $employee->user;
        $this->assertNotNull($user);
        $this->assertSame('new.hire@maggadit.ly', $user->email);
        $this->assertTrue($user->hasRole('employee'));
        $this->assertTrue($user->is_active);
    }

    public function test_the_new_account_can_log_in_to_the_mobile_api_with_the_employee_number(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.employees.store'), $this->payload())
            ->assertRedirect();

        $this->postJson('/api/v1/auth/login', [
            'employee_number' => 'EMP-9001',
            'password' => 'SecretPass123',
            'device_name' => 'test',
        ])->assertOk()->assertJsonStructure(['token', 'employee']);
    }

    public function test_an_employee_can_be_created_without_a_login_when_the_toggle_is_off(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.employees.store'), $this->payload([
                'create_account' => '0',
                'account_email' => null,
                'account_password' => null,
            ]))
            ->assertRedirect();

        $employee = Employee::query()->where('employee_number', 'EMP-9001')->firstOrFail();
        $this->assertNull($employee->user_id);
    }

    public function test_the_account_email_must_be_unique(): void
    {
        User::factory()->create(['email' => 'taken@maggadit.ly']);

        $this->actingAs($this->admin)
            ->post(route('admin.employees.store'), $this->payload([
                'account_email' => 'taken@maggadit.ly',
                'email' => 'taken@maggadit.ly',
            ]))
            ->assertSessionHasErrors('account_email');

        $this->assertDatabaseMissing('employees', ['employee_number' => 'EMP-9001']);
    }

    public function test_a_short_password_is_rejected(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.employees.store'), $this->payload([
                'account_password' => 'short',
            ]))
            ->assertSessionHasErrors('account_password');
    }

    public function test_resetting_the_password_revokes_mobile_tokens(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.employees.store'), $this->payload());

        $employee = Employee::query()->where('employee_number', 'EMP-9001')->firstOrFail();
        $employee->user->createToken('mobile')->plainTextToken;

        $this->actingAs($this->admin)
            ->put(route('admin.employees.update', $employee), $this->payload([
                'reset_password' => 'BrandNewPass123',
            ]))
            ->assertRedirect();

        $this->assertSame(0, $employee->user->tokens()->count());
    }
}
