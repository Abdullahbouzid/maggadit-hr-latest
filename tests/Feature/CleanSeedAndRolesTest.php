<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\Employee;
use App\Models\LeaveType;
use App\Models\OfficialHoliday;
use App\Models\User;
use App\Models\WorkLocation;
use App\Models\WorkSchedule;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class CleanSeedAndRolesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow(Carbon::parse('2026-03-02 09:00:00'));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    private function admin(): User
    {
        return User::query()->where('email', 'admin@maggadit.ly')->firstOrFail();
    }

    public function test_database_seeder_only_creates_roles_permissions_and_one_admin(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(1, User::query()->count());
        $admin = $this->admin();
        $this->assertSame('super_admin', $admin->getRoleNames()->first());
        $this->assertSame(Permission::query()->count(), $admin->getAllPermissions()->count());
        $this->assertTrue($admin->can('settings.manage'));
        $this->assertTrue($admin->can('roles.create'));

        $this->assertGreaterThanOrEqual(6, Role::query()->count());
        $this->assertGreaterThan(0, Permission::query()->count());

        $this->assertSame(0, Employee::query()->count());
        $this->assertSame(0, WorkLocation::query()->count());
        $this->assertSame(0, Department::query()->count());
        $this->assertSame(0, LeaveType::query()->count());
        $this->assertSame(0, OfficialHoliday::query()->count());
        $this->assertSame(0, WorkSchedule::query()->count());
    }

    public function test_admin_can_create_a_role_with_permissions_and_delete_it(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);

        $this->actingAs($this->admin())
            ->post(route('admin.roles.store'), [
                'name' => 'warehouse_manager',
                'permissions' => ['employees.view', 'attendance.view', 'reports.view'],
            ])
            ->assertRedirect();

        $role = Role::query()->where('name', 'warehouse_manager')->firstOrFail();
        $this->assertTrue($role->hasPermissionTo('employees.view'));
        $this->assertTrue($role->hasPermissionTo('attendance.view'));
        $this->assertTrue($role->hasPermissionTo('reports.view'));

        $this->actingAs($this->admin())
            ->get(route('admin.roles.index'))
            ->assertOk()
            ->assertSee('warehouse_manager');

        $this->actingAs($this->admin())
            ->delete(route('admin.roles.destroy', $role))
            ->assertRedirect(route('admin.roles.index'));

        $this->assertDatabaseMissing('roles', ['id' => $role->id]);
    }

    public function test_role_assigned_to_users_and_super_admin_role_cannot_be_deleted(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $admin = $this->admin();

        $role = Role::query()->create(['name' => 'warehouse_manager', 'guard_name' => 'web']);
        $user = User::factory()->create();
        $user->assignRole($role);

        $this->actingAs($admin)
            ->delete(route('admin.roles.destroy', $role))
            ->assertSessionHasErrors('role');
        $this->assertDatabaseHas('roles', ['id' => $role->id]);

        $superAdmin = Role::query()->where('name', 'super_admin')->firstOrFail();
        $this->actingAs($admin)
            ->delete(route('admin.roles.destroy', $superAdmin))
            ->assertSessionHasErrors('role');
        $this->assertDatabaseHas('roles', ['id' => $superAdmin->id]);
    }

    public function test_role_creation_requires_valid_unique_name_and_permission(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $admin = $this->admin();

        $this->actingAs($admin)
            ->post(route('admin.roles.store'), ['name' => 'admin'])
            ->assertSessionHasErrors('name');

        $this->actingAs($admin)
            ->post(route('admin.roles.store'), ['name' => 'bad role!'])
            ->assertSessionHasErrors('name');

        $this->actingAs($admin)
            ->post(route('admin.roles.store'), [
                'name' => 'custom_role',
                'permissions' => ['does.not.exist'],
            ])
            ->assertSessionHasErrors('permissions.0');

        $this->assertDatabaseMissing('roles', ['name' => 'custom_role']);
    }
}
