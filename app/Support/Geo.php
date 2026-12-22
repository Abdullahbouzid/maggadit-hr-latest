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

    /**
     * Shrink a polygon inwards by the given margin (meters).
     *
     * Each edge is pushed towards the interior and consecutive edges are
     * intersected again, so the result is the "safe" area an employee must
     * stand in — GPS drift near the drawn border no longer counts as inside.
     *
     * @param  array<int, array{0: float|int, 1: float|int}>  $polygon
     * @return array<int, array{0: float, 1: float}>
     */
    public static function insetPolygon(array $polygon, float $meters): array
    {
        $count = count($polygon);

        if ($count < 3 || $meters <= 0) {
            return array_map(fn (array $p): array => [(float) $p[0], (float) $p[1]], $polygon);
        }

        $meanLat = array_sum(array_map(fn (array $p): float => (float) $p[0], $polygon)) / $count;
        $metersPerDegreeLat = 110540.0;
        $metersPerDegreeLng = 111320.0 * cos(deg2rad($meanLat));

        // Work on a local metric plane so the offset is a true distance.
        $plane = array_map(fn (array $p): array => [
            (float) $p[1] * $metersPerDegreeLng,
            (float) $p[0] * $metersPerDegreeLat,
        ], $polygon);

        $signedArea = 0.0;
        for ($i = 0; $i < $count; $i++) {
            $current = $plane[$i];
            $next = $plane[($i + 1) % $count];
            $signedArea += $current[0] * $next[1] - $next[0] * $current[1];
        }

        // Counter-clockwise polygons get their inward normal on the left side.
        $orientation = $signedArea >= 0 ? 1.0 : -1.0;

        $lines = [];
        for ($i = 0; $i < $count; $i++) {
            $a = $plane[$i];
            $b = $plane[($i + 1) % $count];

            $dx = $b[0] - $a[0];
            $dy = $b[1] - $a[1];
            $length = sqrt($dx * $dx + $dy * $dy);

            if ($length === 0.0) {
                continue;
            }

            $nx = -$dy / $length * $orientation;
            $ny = $dx / $length * $orientation;

            $lines[] = [
                [$a[0] + $nx * $meters, $a[1] + $ny * $meters],
                [$b[0] + $nx * $meters, $b[1] + $ny * $meters],
            ];
        }

        $lineCount = count($lines);
        if ($lineCount < 3) {
            return [];
        }

        $result = [];
        for ($i = 0; $i < $lineCount; $i++) {
            $first = $lines[($i - 1 + $lineCount) % $lineCount];
            $second = $lines[$i];

            $intersection = self::lineIntersection($first[0], $first[1], $second[0], $second[1]);

            if ($intersection === null) {
                // Parallel edges (straight runs): use the offset start point.
                $intersection = $second[0];
            }

            $result[] = [
                $intersection[1] / $metersPerDegreeLat,
                $intersection[0] / $metersPerDegreeLng,
            ];
        }

        // A margin wider than the shape collapses the polygon — fall back to the original.
        if (self::polygonAreaSqm($result) < 1.0) {
            return [];
        }

        return $result;
    }

    /**
     * @return array{0: float, 1: float}|null
     */
    private static function lineIntersection(array $a1, array $a2, array $b1, array $b2): ?array
    {
        $d1x = $a2[0] - $a1[0];
        $d1y = $a2[1] - $a1[1];
        $d2x = $b2[0] - $b1[0];
        $d2y = $b2[1] - $b1[1];

        $denominator = $d1x * $d2y - $d1y * $d2x;

        if (abs($denominator) < 1e-9) {
            return null;
        }

        $t = (($b1[0] - $a1[0]) * $d2y - ($b1[1] - $a1[1]) * $d2x) / $denominator;

        return [$a1[0] + $t * $d1x, $a1[1] + $t * $d1y];
    }
}
