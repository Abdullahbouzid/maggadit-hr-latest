<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\EmployeeTransfer;
use App\Models\User;
use App\Models\WorkLocation;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class EmployeeLocationsAdminTest extends TestCase
{
    use RefreshDatabase;

    private Employee $employee;

    private WorkLocation $headquarters;

    private WorkLocation $branch;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow(Carbon::parse('2026-03-02 09:00:00'));
        $this->seed(RolesAndPermissionsSeeder::class);

        $this->headquarters = WorkLocation::query()->create([
            'code' => 'HQ',
            'name_ar' => 'المقر الرئيسي',
            'city' => 'طرابلس',
            'latitude' => 32.8872,
            'longitude' => 13.1913,
            'geofence_radius_m' => 100,
            'is_active' => true,
        ]);

        $this->branch = WorkLocation::query()->create([
            'code' => 'BR1',
            'name_ar' => 'الفرع الأول',
            'city' => 'بنغازي',
            'latitude' => 32.1167,
            'longitude' => 20.0667,
            'geofence_radius_m' => 200,
            'is_active' => true,
        ]);

        $this->employee = Employee::query()->create([
            'employee_number' => 'EMP-6001',
            'full_name_ar' => 'نور المواقع',
            'hire_date' => '2025-01-01',
            'work_location_id' => $this->headquarters->id,
            'daily_hours' => 8,
        ]);

        $this->employee->locations()->attach($this->branch->id, ['is_primary' => false]);

        $this->admin = User::factory()->create();
        $this->admin->assignRole('super_admin');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_transfers_page_lists_employees_with_their_multiple_locations(): void
    {
        $this->actingAs($this->admin)
            ->get(route('admin.transfers.index'))
            ->assertOk()
            ->assertSee(__('مواقع العمل المتعددة للموظفين'))
            ->assertSee('نور المواقع')
            ->assertSee('المقر الرئيسي')
            ->assertSee('الفرع الأول')
            ->assertSee(route('admin.transfers.locations', ['employee' => $this->employee->id]), false);
    }

    public function test_transfers_page_can_filter_by_location(): void
    {
        $other = Employee::query()->create([
            'employee_number' => 'EMP-6002',
            'full_name_ar' => 'سالم المقر',
            'hire_date' => '2025-01-01',
            'work_location_id' => $this->headquarters->id,
            'daily_hours' => 8,
        ]);

        $this->actingAs($this->admin)
            ->get(route('admin.transfers.index', ['location' => $this->branch->id]))
            ->assertOk()
            ->assertSee('نور المواقع')
            ->assertDontSee($other->full_name_ar);
    }

    public function test_transfer_history_stays_available(): void
    {
        EmployeeTransfer::query()->create([
            'employee_id' => $this->employee->id,
            'from_location_id' => $this->headquarters->id,
            'to_location_id' => $this->branch->id,
            'transferred_at' => '2026-02-01',
            'reason' => 'افتتاح الفرع',
        ]);

        $this->actingAs($this->admin)
            ->get(route('admin.transfers.history'))
            ->assertOk()
            ->assertSee(__('سجل التنقلات'))
            ->assertSee('افتتاح الفرع');
    }

    public function test_employee_page_shows_assigned_check_in_locations(): void
    {
        $this->actingAs($this->admin)
            ->get(route('admin.employees.show', $this->employee))
            ->assertOk()
            ->assertSee(__('مواقع تسجيل الحضور والانصراف'))
            ->assertSee('الفرع الأول')
            ->assertSee('200')
            ->assertSee(__('أساسي · فعّال'))
            ->assertSee(__('فعّال'));
    }

    public function test_syncing_locations_updates_primary_and_assignment(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.transfers.locations.sync', $this->employee), [
                'locations' => [$this->headquarters->id, $this->branch->id],
                'primary' => $this->branch->id,
            ])
            ->assertRedirect(route('admin.transfers.locations', ['employee' => $this->employee->id]));

        $this->assertSame($this->branch->id, $this->employee->refresh()->work_location_id);
        $this->assertTrue(
            (bool) $this->employee->locations()->where('work_locations.id', $this->branch->id)->first()?->pivot->is_primary
        );
    }
}
