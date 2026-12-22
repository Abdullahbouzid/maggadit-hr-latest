<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class RolePermissionMatrixTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolesAndPermissionsSeeder::class);
    }

    public function test_matrix_page_lists_roles_and_permission_groups(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('super_admin');

        $this->actingAs($admin)
            ->get(route('admin.roles.index'))
            ->assertOk()
            ->assertViewHas('roles')
            ->assertViewHas('groups');
    }

    public function test_admin_can_sync_role_permissions(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('super_admin');

        $role = Role::findByName('supervisor');

        $this->actingAs($admin)
            ->put(route('admin.roles.update', $role), [
                'permissions' => ['employees.view', 'attendance.view'],
            ])
            ->assertRedirect(route('admin.roles.index'));

        $this->assertEqualsCanonicalizing(
            ['employees.view', 'attendance.view'],
            $role->fresh()->permissions->pluck('name')->all(),
        );
    }

    public function test_super_admin_role_cannot_be_edited(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('super_admin');

        $role = Role::findByName('super_admin');
        $before = $role->permissions->count();

        $this->actingAs($admin)
            ->put(route('admin.roles.update', $role), ['permissions' => ['employees.view']])
            ->assertSessionHasErrors('permissions');

        $this->assertSame($before, $role->fresh()->permissions->count());
    }

    public function test_matrix_requires_permission(): void
    {
        $employee = User::factory()->create();
        $employee->assignRole('employee');

        $this->actingAs($employee)->get(route('admin.roles.index'))->assertForbidden();
    }
}
