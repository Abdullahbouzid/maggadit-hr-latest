import 'dart:math' as math;

/// Haversine distance in meters; the server repeats this calculation and is
/// the authority for accepting or rejecting a check-in.
double distanceInMeters({
  required double fromLat,
  required double fromLng,
  required double toLat,
  required double toLng,
}) {
  const earthRadius = 6371000.0;
  final dLat = _rad(toLat - fromLat);
  final dLng = _rad(toLng - fromLng);
  final a =
      math.sin(dLat / 2) * math.sin(dLat / 2) +
      math.cos(_rad(fromLat)) *
          math.cos(_rad(toLat)) *
          math.sin(dLng / 2) *
          math.sin(dLng / 2);
  return earthRadius * 2 * math.atan2(math.sqrt(a), math.sqrt(1 - a));
}

double _rad(double degrees) => degrees * math.pi / 180;

/// Ray casting test used when a work location is defined by a drawn polygon.
bool pointInPolygon({
  required double lat,
  required double lng,
  required List<List<double>> polygon,
}) {
  if (polygon.length < 3) return false;

  var inside = false;
  for (var i = 0, j = polygon.length - 1; i < polygon.length; j = i++) {
    final latI = polygon[i][0];
    final lngI = polygon[i][1];
    final latJ = polygon[j][0];
    final lngJ = polygon[j][1];

    final crosses =
        (lngI > lng) != (lngJ > lng) &&
        lat <
            (latJ - latI) * (lng - lngI) / ((lngJ - lngI) == 0 ? 1e-12 : (lngJ - lngI)) +
                latI;

    if (crosses) inside = !inside;
  }

  return inside;
}

/// Distance in meters from the point to the polygon boundary (0 when inside).
double distanceToPolygonMeters({
  required double lat,
  required double lng,
  required List<List<double>> polygon,
}) {
  if (polygon.length < 2) {
    return polygon.isEmpty
        ? 0
        : distanceInMeters(
            fromLat: lat,
            fromLng: lng,
            toLat: polygon.first[0],
            toLng: polygon.first[1],
          );
  }

  if (pointInPolygon(lat: lat, lng: lng, polygon: polygon)) return 0;

  final metersPerDegreeLat = 110540.0;
  final metersPerDegreeLng = 111320.0 * math.cos(_rad(lat));

  List<double> toLocal(List<double> point) => [
    (point[1] - lng) * metersPerDegreeLng,
    (point[0] - lat) * metersPerDegreeLat,
  ];

  var nearest = double.infinity;
  for (var i = 0; i < polygon.length; i++) {
    final a = toLocal(polygon[i]);
    final b = toLocal(polygon[(i + 1) % polygon.length]);
    final distance = _distanceToSegment(0, 0, a[0], a[1], b[0], b[1]);
    if (distance < nearest) nearest = distance;
  }

  return nearest;
}

double _distanceToSegment(
  double px,
  double py,
  double ax,
  double ay,
  double bx,
  double by,
) {
  final dx = bx - ax;
  final dy = by - ay;
  final lengthSquared = dx * dx + dy * dy;

  if (lengthSquared == 0) {
    final ddx = px - ax;
    final ddy = py - ay;
    return math.sqrt(ddx * ddx + ddy * ddy);
  }

  var t = ((px - ax) * dx + (py - ay) * dy) / lengthSquared;
  t = t.clamp(0.0, 1.0);
  final closestX = ax + t * dx;
  final closestY = ay + t * dy;
  final ddx = px - closestX;
  final ddy = py - closestY;
  return math.sqrt(ddx * ddx + ddy * ddy);
}
