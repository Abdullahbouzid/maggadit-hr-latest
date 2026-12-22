<?php

namespace Tests\Feature;

use App\Models\WorkLocation;
use App\Support\Geo;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PolygonInsetTest extends TestCase
{
    use RefreshDatabase;

    private const SQUARE = [
        [32.9000, 13.1000],
        [32.9000, 13.1010],
        [32.8990, 13.1010],
        [32.8990, 13.1000],
    ];

    public function test_inset_shrinks_the_polygon_by_the_margin(): void
    {
        $inner = Geo::insetPolygon(self::SQUARE, 10);

        $this->assertCount(4, $inner);
        $this->assertLessThan(Geo::polygonAreaSqm(self::SQUARE), Geo::polygonAreaSqm($inner));
        $this->assertEqualsWithDelta(80 * 83, Geo::polygonAreaSqm($inner), 120);
    }

    public function test_point_near_the_border_is_outside_the_accepted_area(): void
    {
        $location = WorkLocation::query()->create([
            'code' => 'PLY',
            'name_ar' => 'موقع مرسوم',
            'latitude' => 32.8995,
            'longitude' => 13.1005,
            'geofence_type' => 'polygon',
            'geofence_polygon' => self::SQUARE,
            'geofence_radius_m' => 400,
            'geofence_inset_m' => 15,
            'is_active' => true,
        ]);

        $this->assertTrue($location->containsPoint(32.8995, 13.1005));
        $this->assertFalse($location->containsPoint(32.89902, 13.10002));
    }

    public function test_payload_exposes_the_inner_polygon_for_the_app(): void
    {
        $location = WorkLocation::query()->create([
            'code' => 'PLY2',
            'name_ar' => 'موقع مرسوم',
            'latitude' => 32.8995,
            'longitude' => 13.1005,
            'geofence_type' => 'polygon',
            'geofence_polygon' => self::SQUARE,
            'geofence_radius_m' => 400,
            'geofence_inset_m' => 20,
            'is_active' => true,
        ]);

        $payload = $location->geofencePayload();

        $this->assertSame('polygon', $payload['geofence_type']);
        $this->assertSame(20, $payload['inset_m']);
        $this->assertCount(4, $payload['allowed_polygon']);
        $this->assertNotEquals($payload['polygon'], $payload['allowed_polygon']);
    }
}
