<?php

namespace Tests\Feature;

use App\DTOs\GeoPoint;
use App\Exceptions\AttendanceException;
use App\Models\Employee;
use App\Models\User;
use App\Models\WorkLocation;
use App\Services\Attendance\AttendanceService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class GeofenceSelectionTest extends TestCase
{
    use RefreshDatabase;

    private Employee $employee;

    private WorkLocation $headOffice;

    private WorkLocation $branch;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow(Carbon::parse('2026-03-02 08:00:00'));

        $this->headOffice = WorkLocation::query()->create([
            'code' => 'HQ',
            'name_ar' => 'المقر الرئيسي',
            'latitude' => 32.8872,
            'longitude' => 13.1913,
            'geofence_radius_m' => 3,
            'geofence_type' => 'circle',
            'is_active' => true,
        ]);

        $this->branch = WorkLocation::query()->create([
            'code' => 'BR1',
            'name_ar' => 'الفرع الأول',
            'latitude' => 32.9000,
            'longitude' => 13.2000,
            'geofence_radius_m' => 150,
            'geofence_type' => 'circle',
            'is_active' => true,
        ]);

        $this->employee = Employee::query()->create([
            'user_id' => User::factory()->create()->id,
            'employee_number' => 'EMP-0002',
            'full_name_ar' => 'سارة الاختبار',
            'hire_date' => '2025-01-01',
            'work_location_id' => $this->headOffice->id,
            'daily_hours' => 8,
            'start_time' => '08:00',
            'end_time' => '16:00',
            'grace_minutes' => 15,
        ]);

        $this->employee->locations()->attach($this->branch->id, ['is_primary' => false]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_small_centre_radius_accepts_a_point_within_the_gps_accuracy_buffer(): void
    {
        // ~7 m north of the centre with a 3 m radius: only the 10 m accuracy makes it valid.
        $record = app(AttendanceService::class)
            ->checkIn($this->employee, $this->point(32.887263, 13.1913, 10.0));

        $this->assertSame($this->headOffice->id, $record->work_location_id);
        $this->assertGreaterThan(3, $record->check_in_distance_m);
    }

    public function test_small_centre_radius_rejects_far_points_even_with_accuracy_buffer(): void
    {
        $this->expectException(AttendanceException::class);

        try {
            app(AttendanceService::class)->checkIn($this->employee, $this->point(32.8882, 13.1913, 10.0));
        } catch (AttendanceException $e) {
            $this->assertSame('outside_geofence', $e->reason);

            throw $e;
        }
    }

    public function test_accuracy_buffer_can_be_disabled(): void
    {
        config(['hr.attendance.use_accuracy_slack' => false]);

        $this->expectException(AttendanceException::class);

        app(AttendanceService::class)->checkIn($this->employee, $this->point(32.887263, 13.1913, 10.0));
    }

    public function test_employee_can_punch_at_any_assigned_location(): void
    {
        $record = app(AttendanceService::class)
            ->checkIn($this->employee, $this->point(32.9001, 13.2001), $this->branch->id);

        $this->assertSame($this->branch->id, $record->work_location_id);
    }

    public function test_punching_at_a_location_that_is_not_assigned_is_rejected(): void
    {
        $other = WorkLocation::query()->create([
            'code' => 'BR9',
            'name_ar' => 'فرع غير مسند',
            'latitude' => 32.9100,
            'longitude' => 13.2100,
            'geofence_radius_m' => 200,
            'is_active' => true,
        ]);

        try {
            app(AttendanceService::class)->checkIn($this->employee, $this->point(32.9100, 13.2100), $other->id);
            $this->fail('Expected AttendanceException');
        } catch (AttendanceException $e) {
            $this->assertSame('location_not_assigned', $e->reason);
        }
    }

    public function test_punching_at_a_selected_location_outside_its_geofence_is_rejected(): void
    {
        try {
            app(AttendanceService::class)->checkIn($this->employee, $this->point(32.8920, 13.1913), $this->branch->id);
            $this->fail('Expected AttendanceException');
        } catch (AttendanceException $e) {
            $this->assertSame('outside_geofence', $e->reason);
            $this->assertSame('الفرع الأول', $e->context['location'] ?? null);
        }
    }

    public function test_small_polygon_keeps_its_centre_usable_despite_the_safety_inset(): void
    {
        // ~30 m across, smaller than the default 15 m polygon inset.
        $office = WorkLocation::query()->create([
            'code' => 'HQP',
            'name_ar' => 'مقر صغير',
            'latitude' => 32.88720,
            'longitude' => 13.19130,
            'geofence_radius_m' => 15,
            'geofence_type' => 'polygon',
            'geofence_inset_m' => 15,
            'geofence_polygon' => [
                [32.88735, 13.19115],
                [32.88735, 13.19145],
                [32.88705, 13.19145],
                [32.88705, 13.19115],
            ],
            'is_active' => true,
        ]);

        $this->employee->forceFill(['work_location_id' => $office->id])->save();

        $this->assertGreaterThanOrEqual(3, count($office->allowedPolygonPoints()));
        $this->assertTrue($office->containsPoint(32.88720, 13.19130));

        $record = app(AttendanceService::class)
            ->checkIn($this->employee, $this->point(32.88720, 13.19130, 10.0));

        $this->assertSame($office->id, $record->work_location_id);
    }

    public function test_large_polygon_is_still_shrunk_by_the_safety_inset(): void
    {
        $yard = WorkLocation::query()->create([
            'code' => 'YRD',
            'name_ar' => 'ساحة كبيرة',
            'latitude' => 32.88720,
            'longitude' => 13.19130,
            'geofence_radius_m' => 120,
            'geofence_type' => 'polygon',
            'geofence_inset_m' => 15,
            'geofence_polygon' => [
                [32.88820, 13.19030],
                [32.88820, 13.19230],
                [32.88620, 13.19230],
                [32.88620, 13.19030],
            ],
            'is_active' => true,
        ]);

        $allowed = $yard->allowedPolygonPoints();

        $this->assertLessThan(
            \App\Support\Geo::polygonAreaSqm($yard->polygonPoints()),
            \App\Support\Geo::polygonAreaSqm($allowed),
        );
        $this->assertTrue($yard->containsPoint(32.88720, 13.19130));
        $this->assertFalse($yard->containsPoint(32.88810, 13.19130));
    }

    private function point(float $lat, float $lng, float $accuracy = 10.0): GeoPoint
    {
        return new GeoPoint($lat, $lng, $accuracy, 'Test Device', '127.0.0.1', false);
    }
}
