<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\Employee;
use App\Models\OfficialHoliday;
use App\Models\User;
use App\Models\WorkLocation;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Tests\TestCase;

class BulkDeleteTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow(Carbon::parse('2026-03-02 09:00:00'));
        $this->seed(RolesAndPermissionsSeeder::class);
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

    private function employee(string $number, array $overrides = []): Employee
    {
        $location = WorkLocation::query()->firstOrCreate(
            ['code' => 'HQ'],
            ['name_ar' => 'المقر الرئيسي', 'latitude' => 32.8872, 'longitude' => 13.1913, 'geofence_radius_m' => 100],
        );

        return Employee::query()->create(array_merge([
            'employee_number' => $number,
            'full_name_ar' => 'موظف '.$number,
            'hire_date' => '2025-01-01',
            'work_location_id' => $location->id,
            'daily_hours' => 8,
        ], $overrides));
    }

    public function test_employee_bulk_delete_soft_deletes_valid_rows_and_skips_managers(): void
    {
        $manager = $this->employee('EMP-9101');
        $report = $this->employee('EMP-9102', ['manager_id' => $manager->id]);
        $account = User::factory()->create(['is_active' => true]);
        $account->createToken('app');
        $report->update(['user_id' => $account->id]);

        $this->actingAs($this->admin())
            ->delete(route('admin.employees.bulk-destroy'), ['ids' => [$manager->id, $report->id]])
            ->assertRedirect(route('admin.employees.index'))
            ->assertSessionHas('status');

        $this->assertNotSoftDeleted('employees', ['id' => $manager->id]);
        $this->assertSoftDeleted('employees', ['id' => $report->id]);
        $this->assertFalse($account->fresh()->is_active);
        $this->assertSame(0, $account->tokens()->count());
    }

    public function test_bulk_delete_requires_permission_and_selected_ids(): void
    {
        $employee = $this->employee('EMP-9201');
        $supervisor = User::factory()->create();
        $supervisor->assignRole('supervisor');

        $this->actingAs($supervisor)
            ->delete(route('admin.employees.bulk-destroy'), ['ids' => [$employee->id]])
            ->assertForbidden();

        $this->actingAs($this->admin())
            ->delete(route('admin.employees.bulk-destroy'), ['ids' => []])
            ->assertSessionHasErrors('ids');

        $this->assertNotSoftDeleted('employees', ['id' => $employee->id]);
    }

    public function test_department_bulk_delete_skips_linked_department_and_removes_empty_one(): void
    {
        $empty = Department::query()->create(['code' => 'EMP-D', 'name_ar' => 'قسم فارغ', 'is_active' => true]);
        $linked = Department::query()->create(['code' => 'LNK-D', 'name_ar' => 'قسم مرتبط', 'is_active' => true]);
        $this->employee('EMP-9301', ['department_id' => $linked->id]);

        $this->actingAs($this->admin())
            ->delete(route('admin.departments.bulk-destroy'), ['ids' => [$empty->id, $linked->id]])
            ->assertRedirect(route('admin.departments.index'));

        $this->assertSoftDeleted('departments', ['id' => $empty->id]);
        $this->assertNotSoftDeleted('departments', ['id' => $linked->id]);
    }

    public function test_holiday_and_notification_bulk_delete_work(): void
    {
        $first = OfficialHoliday::query()->create(['name_ar' => 'عطلة أولى', 'start_date' => '2026-04-01', 'end_date' => '2026-04-01']);
        $second = OfficialHoliday::query()->create(['name_ar' => 'عطلة ثانية', 'start_date' => '2026-05-01', 'end_date' => '2026-05-01']);

        $this->actingAs($this->admin())
            ->delete(route('admin.holidays.bulk-destroy'), ['ids' => [$first->id, $second->id]])
            ->assertRedirect(route('admin.holidays.index'));

        $this->assertSoftDeleted('official_holidays', ['id' => $first->id]);
        $this->assertSoftDeleted('official_holidays', ['id' => $second->id]);

        $admin = $this->admin();
        $ids = [];
        for ($i = 0; $i < 2; $i++) {
            $id = (string) Str::uuid();
            $ids[] = $id;
            DatabaseNotification::query()->create([
                'id' => $id,
                'type' => 'App\Notifications\TestNotification',
                'notifiable_type' => User::class,
                'notifiable_id' => $admin->id,
                'data' => ['title' => 'اختبار', 'body' => 'نص'],
            ]);
        }

        $this->actingAs($admin)
            ->delete(route('admin.notifications.bulk-destroy'), ['ids' => $ids])
            ->assertRedirect();

        $this->assertSame(0, DatabaseNotification::query()->whereIn('id', $ids)->count());
    }

    public function test_bulk_delete_controls_render_on_list_pages(): void
    {
        $admin = $this->admin();

        foreach ([
            'admin.announcements.index',
            'admin.attendance.index',
            'admin.departments.index',
            'admin.employees.index',
            'admin.holidays.index',
            'admin.job-positions.index',
            'admin.leave-requests.index',
            'admin.leave-types.index',
            'admin.locations.index',
            'admin.permissions.index',
            'admin.permission-types.index',
            'admin.schedules.index',
            'admin.transfers.history',
            'admin.users.index',
        ] as $route) {
            $response = $this->actingAs($admin)->get(route($route))->assertOk();

            $response->assertSee('js-bulk-check', false)
                ->assertSee('js-bulk-all', false)
                ->assertSee('js-bulk-bar', false);
        }

        $this->actingAs($admin)
            ->get(route('admin.notifications.index'))
            ->assertOk()
            ->assertSee('js-bulk-check', false)
            ->assertSee('js-bulk-all', false);
    }
}
