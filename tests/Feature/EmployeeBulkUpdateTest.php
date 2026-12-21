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

class EmployeeBulkUpdateTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Department $production;

    private Department $quality;

    private JobPosition $operator;

    private JobPosition $inspector;

    private WorkLocation $headquarters;

    private WorkLocation $branch;

    /** @var array<int, Employee> */
    private array $employees = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolesAndPermissionsSeeder::class);

        $this->production = Department::query()->create(['code' => 'PRD', 'name_ar' => 'الإنتاج', 'is_active' => true]);
        $this->quality = Department::query()->create(['code' => 'QLT', 'name_ar' => 'الجودة', 'is_active' => true]);

        $this->operator = JobPosition::query()->create([
            'code' => 'OPR', 'title_ar' => 'عامل إنتاج', 'department_id' => $this->production->id, 'is_active' => true,
        ]);
        $this->inspector = JobPosition::query()->create([
            'code' => 'INS', 'title_ar' => 'مفتش جودة', 'department_id' => $this->quality->id, 'is_active' => true,
        ]);

        $this->headquarters = $this->location('HQ', 'المقر الرئيسي', 32.8872, 13.1913);
        $this->branch = $this->location('BR1', 'الفرع الأول', 32.1167, 20.0667);

        foreach (['EMP-8101', 'EMP-8102', 'EMP-8103'] as $number) {
            $employee = Employee::query()->create([
                'employee_number' => $number,
                'full_name_ar' => 'موظف '.$number,
                'hire_date' => '2025-01-01',
                'work_location_id' => $this->headquarters->id,
                'daily_hours' => 8,
            ]);
            $employee->locations()->attach($this->headquarters->id, ['is_primary' => true]);
            $this->employees[] = $employee;
        }

        $this->admin = User::factory()->create();
        $this->admin->assignRole('super_admin');
    }

    public function test_employees_table_exposes_selection_and_bulk_form(): void
    {
        $this->actingAs($this->admin)
            ->get(route('admin.employees.index'))
            ->assertOk()
            ->assertSee('id="bulk-form"', false)
            ->assertSee('name="employee_ids[]"', false)
            ->assertSee('id="bulk-all"', false)
            ->assertSee(__('تعديل جماعي'));
    }

    public function test_bulk_update_sets_department_and_position_for_selected_employees_only(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.employees.bulk'), [
                'employee_ids' => [$this->employees[0]->id, $this->employees[1]->id],
                'department_id' => $this->quality->id,
                'job_position_id' => $this->inspector->id,
            ])
            ->assertRedirect()
            ->assertSessionHas('status');

        foreach ([0, 1] as $index) {
            $employee = $this->employees[$index]->refresh();
            $this->assertSame($this->quality->id, $employee->department_id);
            $this->assertSame($this->inspector->id, $employee->job_position_id);
        }

        $untouched = $this->employees[2]->refresh();
        $this->assertNull($untouched->department_id);
        $this->assertNull($untouched->job_position_id);
    }

    public function test_bulk_update_appends_locations_and_keeps_the_existing_primary(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.employees.bulk'), [
                'employee_ids' => [$this->employees[0]->id],
                'work_locations' => [$this->branch->id],
                'location_mode' => 'append',
            ])
            ->assertRedirect();

        $employee = $this->employees[0]->refresh();

        $this->assertEqualsCanonicalizing(
            [$this->headquarters->id, $this->branch->id],
            $employee->locations()->pluck('work_locations.id')->all(),
        );
        $this->assertSame($this->headquarters->id, $employee->work_location_id);
    }

    public function test_bulk_update_can_replace_locations_and_promote_the_new_primary(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.employees.bulk'), [
                'employee_ids' => [$this->employees[0]->id, $this->employees[1]->id],
                'work_locations' => [$this->branch->id],
                'location_mode' => 'replace',
                'make_primary' => 1,
            ])
            ->assertRedirect();

        foreach ([0, 1] as $index) {
            $employee = $this->employees[$index]->refresh();

            $this->assertSame([$this->branch->id], $employee->locations()->pluck('work_locations.id')->all());
            $this->assertSame($this->branch->id, $employee->work_location_id);
            $this->assertTrue((bool) $employee->locations()->first()?->pivot->is_primary);
        }
    }

    public function test_bulk_update_requires_at_least_one_change(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.employees.bulk'), [
                'employee_ids' => [$this->employees[0]->id],
            ])
            ->assertSessionHasErrors('employee_ids');

        $this->assertNull($this->employees[0]->refresh()->department_id);
    }

    public function test_bulk_update_rejects_an_empty_selection(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.employees.bulk'), [
                'department_id' => $this->quality->id,
            ])
            ->assertSessionHasErrors('employee_ids');
    }

    public function test_bulk_update_requires_the_update_permission(): void
    {
        $viewer = User::factory()->create();
        $viewer->assignRole('employee');

        $this->actingAs($viewer)
            ->post(route('admin.employees.bulk'), [
                'employee_ids' => [$this->employees[0]->id],
                'department_id' => $this->quality->id,
            ])
            ->assertForbidden();
    }

    private function location(string $code, string $name, float $latitude, float $longitude): WorkLocation
    {
        return WorkLocation::query()->create([
            'code' => $code,
            'name_ar' => $name,
            'city' => 'طرابلس',
            'latitude' => $latitude,
            'longitude' => $longitude,
            'geofence_radius_m' => 100,
            'is_active' => true,
        ]);
    }
}
