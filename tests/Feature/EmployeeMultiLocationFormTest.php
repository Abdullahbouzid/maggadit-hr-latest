<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\User;
use App\Models\WorkLocation;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EmployeeMultiLocationFormTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private WorkLocation $headquarters;

    private WorkLocation $branch;

    private WorkLocation $warehouse;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolesAndPermissionsSeeder::class);

        $this->headquarters = $this->location('HQ', 'المقر الرئيسي', 32.8872, 13.1913);
        $this->branch = $this->location('BR1', 'الفرع الأول', 32.1167, 20.0667);
        $this->warehouse = $this->location('WH1', 'المستودع', 32.9000, 13.1800);

        $this->admin = User::factory()->create();
        $this->admin->assignRole('super_admin');
    }

    public function test_create_form_lists_locations_as_checkboxes_with_primary_choice(): void
    {
        $this->actingAs($this->admin)
            ->get(route('admin.employees.create'))
            ->assertOk()
            ->assertSee(__('مواقع العمل المسندة'))
            ->assertSee('name="work_locations[]"', false)
            ->assertSee('name="primary_location_id"', false)
            ->assertSee('المقر الرئيسي')
            ->assertSee('الفرع الأول')
            ->assertDontSee('name="termination_date"', false);
    }

    public function test_store_assigns_multiple_locations_and_marks_the_primary(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.employees.store'), $this->payload([
                'work_locations' => [$this->headquarters->id, $this->branch->id, $this->warehouse->id],
                'primary_location_id' => $this->branch->id,
            ]))
            ->assertRedirect();

        $employee = Employee::query()->where('employee_number', 'EMP-9001')->firstOrFail();

        $this->assertSame($this->branch->id, $employee->work_location_id);
        $this->assertEqualsCanonicalizing(
            [$this->headquarters->id, $this->branch->id, $this->warehouse->id],
            $employee->locations()->pluck('work_locations.id')->all(),
        );
        $this->assertTrue((bool) $employee->locations()->where('work_locations.id', $this->branch->id)->first()?->pivot->is_primary);
        $this->assertFalse((bool) $employee->locations()->where('work_locations.id', $this->headquarters->id)->first()?->pivot->is_primary);
    }

    public function test_primary_falls_back_to_the_first_selected_location(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.employees.store'), $this->payload([
                'work_locations' => [$this->warehouse->id, $this->headquarters->id],
            ]))
            ->assertRedirect();

        $employee = Employee::query()->where('employee_number', 'EMP-9001')->firstOrFail();

        $this->assertSame($this->warehouse->id, $employee->work_location_id);
    }

    public function test_update_syncs_the_selected_set_and_keeps_history_of_the_primary(): void
    {
        $employee = Employee::query()->create([
            'employee_number' => 'EMP-9002',
            'full_name_ar' => 'سالم المواقع',
            'hire_date' => '2025-01-01',
            'work_location_id' => $this->headquarters->id,
            'daily_hours' => 8,
        ]);
        $employee->locations()->attach($this->headquarters->id, ['is_primary' => true]);

        $this->actingAs($this->admin)
            ->put(route('admin.employees.update', $employee), $this->payload([
                'employee_number' => 'EMP-9002',
                'full_name_ar' => 'سالم المواقع',
                'work_locations' => [$this->branch->id, $this->warehouse->id],
                'primary_location_id' => $this->warehouse->id,
            ]))
            ->assertRedirect(route('admin.employees.show', $employee));

        $this->assertSame($this->warehouse->id, $employee->refresh()->work_location_id);
        $this->assertEqualsCanonicalizing(
            [$this->branch->id, $this->warehouse->id],
            $employee->locations()->pluck('work_locations.id')->all(),
        );
    }

    public function test_submitting_no_locations_clears_the_assignment(): void
    {
        $employee = Employee::query()->create([
            'employee_number' => 'EMP-9003',
            'full_name_ar' => 'نور بلا موقع',
            'hire_date' => '2025-01-01',
            'work_location_id' => $this->headquarters->id,
            'daily_hours' => 8,
        ]);
        $employee->locations()->attach($this->headquarters->id, ['is_primary' => true]);

        $this->actingAs($this->admin)
            ->put(route('admin.employees.update', $employee), $this->payload([
                'employee_number' => 'EMP-9003',
                'full_name_ar' => 'نور بلا موقع',
                'locations_submitted' => 1,
            ]))
            ->assertRedirect();

        $this->assertNull($employee->refresh()->work_location_id);
        $this->assertSame(0, $employee->locations()->count());
    }

    public function test_employee_profile_no_longer_shows_termination_date(): void
    {
        $employee = Employee::query()->create([
            'employee_number' => 'EMP-9004',
            'full_name_ar' => 'هبة الملف',
            'hire_date' => '2025-01-01',
            'work_location_id' => $this->headquarters->id,
            'daily_hours' => 8,
        ]);

        $this->actingAs($this->admin)
            ->get(route('admin.employees.show', $employee))
            ->assertOk()
            ->assertDontSee(__('تاريخ انتهاء الخدمة'))
            ->assertSee(__('مواقع تسجيل الحضور والانصراف'));
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'employee_number' => 'EMP-9001',
            'full_name_ar' => 'موظف متعدد المواقع',
            'hire_date' => '2025-01-01',
            'employment_type' => 'full_time',
            'status' => 'active',
            'locations_submitted' => 1,
        ], $overrides);
    }

    private function location(string $code, string $name, float $lat, float $lng): WorkLocation
    {
        return WorkLocation::query()->create([
            'code' => $code,
            'name_ar' => $name,
            'city' => 'طرابلس',
            'latitude' => $lat,
            'longitude' => $lng,
            'geofence_radius_m' => 100,
            'is_active' => true,
        ]);
    }
}
