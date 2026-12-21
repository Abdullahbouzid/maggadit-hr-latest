<?php

namespace App\Support;

class Geo
{
    public const EARTH_RADIUS_METERS = 6371000;

    /**
     * Haversine distance in meters between two coordinates.
     */
    public static function distanceMeters(
        float $lat1,
        float $lng1,
        float $lat2,
        float $lng2,
    ): float {
        $latFrom = deg2rad($lat1);
        $latTo = deg2rad($lat2);
        $latDelta = $latTo - $latFrom;
        $lngDelta = deg2rad($lng2 - $lng1);

        $a = sin($latDelta / 2) ** 2
            + cos($latFrom) * cos($latTo) * sin($lngDelta / 2) ** 2;

        return 2 * self::EARTH_RADIUS_METERS * asin(min(1.0, sqrt($a)));
    }

    /**
     * Whether a point falls inside a polygon drawn as [[lat, lng], ...].
     *
     * Ray casting on the longitude axis; accurate for the small areas a work
     * site geofence covers.
     *
     * @param  array<int, array{0: float|int, 1: float|int}>  $polygon
     */
    public static function pointInPolygon(float $lat, float $lng, array $polygon): bool
    {
        $points = array_values(array_map(
            fn (array $pair): array => [(float) $pair[0], (float) $pair[1]],
            $polygon,
        ));

        $count = count($points);
        if ($count < 3) {
            return false;
        }

        $inside = false;
        for ($i = 0, $j = $count - 1; $i < $count; $j = $i++) {
            [$latI, $lngI] = $points[$i];
            [$latJ, $lngJ] = $points[$j];

            $crosses = (($lngI > $lng) !== ($lngJ > $lng))
                && ($lat < ($latJ - $latI) * ($lng - $lngI) / (($lngJ - $lngI) ?: 1e-12) + $latI);

            if ($crosses) {
                $inside = ! $inside;
            }
        }

        return $inside;
    }

    /**
     * Distance in meters from a point to the polygon boundary (0 when inside).
     *
     * @param  array<int, array{0: float|int, 1: float|int}>  $polygon
     */
    public static function distanceToPolygonMeters(float $lat, float $lng, array $polygon): float
    {
        $points = array_values(array_map(
            fn (array $pair): array => [(float) $pair[0], (float) $pair[1]],
            $polygon,
        ));

        $count = count($points);
        if ($count < 2) {
            return $count === 1 ? self::distanceMeters($lat, $lng, $points[0][0], $points[0][1]) : 0.0;
        }

        if (self::pointInPolygon($lat, $lng, $points)) {
            return 0.0;
        }

        $metersPerDegreeLat = 110540.0;
        $metersPerDegreeLng = 111320.0 * cos(deg2rad($lat));
        $toLocal = function (array $point) use ($lat, $lng, $metersPerDegreeLat, $metersPerDegreeLng): array {
            return [($point[1] - $lng) * $metersPerDegreeLng, ($point[0] - $lat) * $metersPerDegreeLat];
        };

        $nearest = INF;
        for ($i = 0; $i < $count; $i++) {
            $a = $toLocal($points[$i]);
            $b = $toLocal($points[($i + 1) % $count]);
            $nearest = min($nearest, self::distanceToSegment(0.0, 0.0, $a[0], $a[1], $b[0], $b[1]));
        }

        return $nearest;
    }

    /**
     * Area of a polygon in square meters (shoelace on a local projection).
     *
     * @param  array<int, array{0: float|int, 1: float|int}>  $polygon
     */
    public static function polygonAreaSqm(array $polygon): float
    {
        $count = count($polygon);
        if ($count < 3) {
            return 0.0;
        }

        $meanLat = array_sum(array_map(fn (array $p): float => (float) $p[0], $polygon)) / $count;
        $metersPerDegreeLat = 110540.0;
        $metersPerDegreeLng = 111320.0 * cos(deg2rad($meanLat));

        $area = 0.0;
        for ($i = 0; $i < $count; $i++) {
            $current = $polygon[$i];
            $next = $polygon[($i + 1) % $count];
            $area += ((float) $current[1] * $metersPerDegreeLng) * ((float) $next[0] * $metersPerDegreeLat)
                - ((float) $next[1] * $metersPerDegreeLng) * ((float) $current[0] * $metersPerDegreeLat);
        }

        return abs($area) / 2;
    }

    /**
     * @param  array<int, array{0: float|int, 1: float|int}>  $polygon
     * @return array{0: float, 1: float}
     */
    public static function centroid(array $polygon): array
    {
        $count = count($polygon);
        if ($count === 0) {
            return [0.0, 0.0];
        }

        $lat = 0.0;
        $lng = 0.0;
        foreach ($polygon as $pair) {
            $lat += (float) $pair[0];
            $lng += (float) $pair[1];
        }

        return [$lat / $count, $lng / $count];
    }

    private static function distanceToSegment(float $px, float $py, float $ax, float $ay, float $bx, float $by): float
    {
        $dx = $bx - $ax;
        $dy = $by - $ay;
        $lengthSquared = $dx * $dx + $dy * $dy;

        if ($lengthSquared === 0.0) {
            return sqrt(($px - $ax) ** 2 + ($py - $ay) ** 2);
        }

        $t = max(0.0, min(1.0, (($px - $ax) * $dx + ($py - $ay) * $dy) / $lengthSquared));
        $closestX = $ax + $t * $dx;
        $closestY = $ay + $t * $dy;

        return sqrt(($px - $closestX) ** 2 + ($py - $closestY) ** 2);
    }
}
