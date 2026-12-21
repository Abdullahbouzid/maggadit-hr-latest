<?php

namespace Tests\Feature;

use App\DTOs\GeoPoint;
use App\Exceptions\AttendanceException;
use App\Models\Employee;
use App\Models\User;
use App\Models\WorkLocation;
use App\Services\Attendance\AttendanceService;
use App\Support\Geo;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class PolygonGeofenceTest extends TestCase
{
    use RefreshDatabase;

    /** A ~200m square around the Tripoli test point. */
    private const SQUARE = [
        [32.8860, 13.1900],
        [32.8860, 13.1926],
        [32.8884, 13.1926],
        [32.8884, 13.1900],
    ];

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow(Carbon::parse('2026-03-02 08:00:00'));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_point_in_polygon_detects_inside_and_outside_points(): void
    {
        $this->assertTrue(Geo::pointInPolygon(32.8872, 13.1913, self::SQUARE));
        $this->assertFalse(Geo::pointInPolygon(32.8872, 13.1950, self::SQUARE));
        $this->assertFalse(Geo::pointInPolygon(32.8800, 13.1913, self::SQUARE));
        $this->assertFalse(Geo::pointInPolygon(32.8872, 13.1913, [[32.8860, 13.1900], [32.8860, 13.1926]]));
    }

    public function test_distance_to_polygon_boundary_is_zero_inside_and_positive_outside(): void
    {
        $this->assertSame(0.0, Geo::distanceToPolygonMeters(32.8872, 13.1913, self::SQUARE));

        $outside = Geo::distanceToPolygonMeters(32.8872, 13.1940, self::SQUARE);
        $this->assertGreaterThan(100, $outside);
        $this->assertLessThan(200, $outside);
    }

    public function test_polygon_area_matches_the_drawn_square(): void
    {
        // Roughly 265m x 245m.
        $area = Geo::polygonAreaSqm(self::SQUARE);

        $this->assertGreaterThan(60000, $area);
        $this->assertLessThan(70000, $area);
    }

    public function test_model_contains_point_uses_the_polygon_when_present(): void
    {
        $location = $this->polygonLocation();

        $this->assertTrue($location->hasPolygon());
        $this->assertTrue($location->containsPoint(32.8872, 13.1913));
        $this->assertFalse($location->containsPoint(32.8872, 13.1940));
    }

    public function test_admin_can_store_a_location_with_a_drawn_polygon(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('super_admin');

        $this->actingAs($admin)->post('/admin/locations', [
            'code' => 'PLG-1',
            'name_ar' => 'موقع مرسوم',
            'latitude' => 32.8872,
            'longitude' => 13.1913,
            'geofence_type' => 'polygon',
            'geofence_polygon' => json_encode(self::SQUARE),
            'is_active' => 1,
        ])->assertRedirect();

        $location = WorkLocation::query()->where('code', 'PLG-1')->firstOrFail();

        $this->assertSame('polygon', $location->geofence_type);
        $this->assertCount(4, $location->polygonPoints());
        $this->assertEqualsWithDelta(32.8872, (float) $location->latitude, 0.0005);
        $this->assertEqualsWithDelta(13.1913, (float) $location->longitude, 0.0005);
        $this->assertGreaterThan(0, $location->geofence_radius_m);
    }

    public function test_polygon_requires_at_least_three_vertices(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('super_admin');

        $this->actingAs($admin)->post('/admin/locations', [
            'code' => 'PLG-2',
            'name_ar' => 'موقع ناقص',
            'latitude' => 32.8872,
            'longitude' => 13.1913,
            'geofence_type' => 'polygon',
            'geofence_polygon' => json_encode([[32.8860, 13.1900], [32.8860, 13.1926]]),
        ])->assertSessionHasErrors('geofence_polygon');

        $this->assertDatabaseMissing('work_locations', ['code' => 'PLG-2']);
    }

    public function test_employee_checks_in_inside_a_polygon_and_is_rejected_outside(): void
    {
        $location = $this->polygonLocation();
        $employee = $this->employee($location);

        $record = app(AttendanceService::class)->checkIn($employee, $this->point(32.8872, 13.1913));
        $this->assertSame($location->id, $record->work_location_id);

        $other = $this->employee($location, 'EMP-0002');

        $this->expectException(AttendanceException::class);

        try {
            app(AttendanceService::class)->checkIn($other, $this->point(32.8872, 13.1945));
        } catch (AttendanceException $e) {
            $this->assertSame('outside_geofence', $e->reason);
            $this->assertSame('polygon', $e->context['geofence']);
            $this->assertGreaterThan(0, $e->context['distance_m']);

            throw $e;
        }
    }

    private function polygonLocation(): WorkLocation
    {
        return WorkLocation::query()->create([
            'code' => 'PLG-HQ',
            'name_ar' => 'مقر مرسوم',
            'latitude' => 32.8872,
            'longitude' => 13.1913,
            'geofence_radius_m' => 160,
            'geofence_type' => 'polygon',
            'geofence_polygon' => self::SQUARE,
            'is_active' => true,
        ]);
    }

    private function employee(WorkLocation $location, string $number = 'EMP-0001'): Employee
    {
        return Employee::query()->create([
            'user_id' => User::factory()->create()->id,
            'employee_number' => $number,
            'full_name_ar' => 'موظف مرسوم',
            'hire_date' => '2025-01-01',
            'work_location_id' => $location->id,
            'daily_hours' => 8,
            'start_time' => '08:00',
            'end_time' => '16:00',
            'grace_minutes' => 15,
        ]);
    }

    private function point(float $lat, float $lng): GeoPoint
    {
        return new GeoPoint($lat, $lng, 10.0, 'Test Device', '127.0.0.1', false);
    }
}
