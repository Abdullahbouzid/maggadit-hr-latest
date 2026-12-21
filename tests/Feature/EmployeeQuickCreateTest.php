<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\JobPosition;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EmployeeQuickCreateTest extends TestCase
{
    use RefreshDatabase;

    public function test_employee_form_preselects_the_first_department_and_position(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('super_admin');

        $department = Department::query()->create(['code' => 'A-DEP', 'name_ar' => 'أول قسم', 'is_active' => true]);
        JobPosition::query()->create([
            'code' => 'A-POS',
            'title_ar' => 'أول مسمى',
            'department_id' => $department->id,
            'is_active' => true,
        ]);

        $response = $this->actingAs($admin)->get('/admin/employees/create')->assertOk();

        $response->assertSee('value="'.$department->id.'" selected', false);
        $response->assertDontSee('الرقم الوطني');
        $response->assertDontSee('تاريخ الميلاد');
        $response->assertDontSee('جدول الدوام');
    }

    public function test_admin_can_quick_create_a_department_from_the_employee_form(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('super_admin');

        $response = $this->actingAs($admin)->postJson('/admin/departments/quick', [
            'name_ar' => 'قسم الجودة',
            'name_en' => 'Quality',
        ]);

        $response->assertOk()->assertJsonStructure(['id', 'name']);

        $this->assertDatabaseHas('departments', ['name_ar' => 'قسم الجودة']);
    }

    public function test_admin_can_quick_create_a_position_linked_to_the_selected_department(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('super_admin');

        $department = Department::query()->create(['code' => 'QA', 'name_ar' => 'الجودة', 'is_active' => true]);

        $response = $this->actingAs($admin)->postJson('/admin/job-positions/quick', [
            'name_ar' => 'مفتش جودة',
            'department_id' => $department->id,
        ]);

        $response->assertOk()->assertJsonStructure(['id', 'name']);

        $this->assertDatabaseHas('job_positions', [
            'title_ar' => 'مفتش جودة',
            'department_id' => $department->id,
        ]);
    }

    public function test_quick_create_requires_permission(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->postJson('/admin/departments/quick', ['name_ar' => 'قسم ممنوع'])
            ->assertForbidden();
    }
}
