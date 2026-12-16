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

class OrgStructureTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolesAndPermissionsSeeder::class);
    }

    private function admin(): User
    {
        $user = User::factory()->create();
        $user->assignRole('super_admin');

        return $user;
    }

    public function test_departments_page_renders_org_chart(): void
    {
        $department = Department::query()->create(['code' => 'PROD', 'name_ar' => 'الإنتاج', 'is_active' => true]);

        $this->actingAs($this->admin())
            ->get(route('admin.departments.index'))
            ->assertOk()
            ->assertSee('الهيكل التنظيمي')
            ->assertSee($department->name_ar);
    }

    public function test_department_can_be_created(): void
    {
        $parent = Department::query()->create(['code' => 'OPS', 'name_ar' => 'العمليات', 'is_active' => true]);

        $this->actingAs($this->admin())
            ->post(route('admin.departments.store'), [
                'code' => 'LOG',
                'name_ar' => 'اللوجستيات',
                'parent_id' => $parent->id,
                'is_active' => '1',
            ])
            ->assertRedirect(route('admin.departments.index'));

        $this->assertDatabaseHas('departments', ['code' => 'LOG', 'parent_id' => $parent->id]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'department.created']);
    }

    public function test_department_code_must_be_unique(): void
    {
        Department::query()->create(['code' => 'HR', 'name_ar' => 'الموارد البشرية', 'is_active' => true]);

        $this->actingAs($this->admin())
            ->post(route('admin.departments.store'), ['code' => 'HR', 'name_ar' => 'قسم مكرر'])
            ->assertSessionHasErrors('code');
    }

    public function test_department_with_employees_cannot_be_deleted(): void
    {
        $department = Department::query()->create(['code' => 'QA', 'name_ar' => 'الجودة', 'is_active' => true]);
        $location = WorkLocation::query()->create([
            'code' => 'HQ', 'name_ar' => 'المقر', 'latitude' => 32.88, 'longitude' => 13.19,
            'geofence_radius_m' => 100, 'is_active' => true,
        ]);

        Employee::query()->create([
            'employee_number' => 'MGD-9001',
            'full_name_ar' => 'موظف تجريبي',
            'department_id' => $department->id,
            'work_location_id' => $location->id,
            'status' => 'active',
            'hire_date' => '2025-01-01',
            'daily_hours' => 8,
            'work_start_time' => '08:00:00',
            'work_end_time' => '16:00:00',
            'grace_minutes' => 10,
        ]);

        $this->actingAs($this->admin())
            ->delete(route('admin.departments.destroy', $department))
            ->assertSessionHasErrors('department');

        $this->assertDatabaseHas('departments', ['id' => $department->id, 'deleted_at' => null]);
    }

    public function test_job_position_can_be_created_and_updated(): void
    {
        $department = Department::query()->create(['code' => 'SALES', 'name_ar' => 'المبيعات', 'is_active' => true]);

        $this->actingAs($this->admin())
            ->post(route('admin.job-positions.store'), [
                'code' => 'SALES-REP',
                'title_ar' => 'مندوب مبيعات',
                'department_id' => $department->id,
                'is_active' => '1',
            ]);

        $position = JobPosition::query()->where('code', 'SALES-REP')->firstOrFail();

        $this->actingAs($this->admin())
            ->put(route('admin.job-positions.update', $position), [
                'code' => 'SALES-REP',
                'title_ar' => 'مندوب مبيعات أول',
                'department_id' => $department->id,
                'is_active' => '1',
            ])
            ->assertRedirect(route('admin.job-positions.show', $position));

        $this->assertSame('مندوب مبيعات أول', $position->fresh()->title_ar);
        $this->assertDatabaseHas('audit_logs', ['action' => 'job-position.updated']);
    }
}
