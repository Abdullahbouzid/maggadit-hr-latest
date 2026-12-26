import 'dart:math' as math;

/// Haversine distance in meters; the server repeats this calculation and is
/// the authority for accepting or rejecting a punch.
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

/// Degrees clockwise from north, from the first point towards the second.
///
/// Used to place the employee dot on the correct side of the site's circle.
double bearingDegrees({
  required double fromLat,
  required double fromLng,
  required double toLat,
  required double toLng,
}) {
  final lat1 = _rad(fromLat);
  final lat2 = _rad(toLat);
  final dLng = _rad(toLng - fromLng);

  final y = math.sin(dLng) * math.cos(lat2);
  final x =
      math.cos(lat1) * math.sin(lat2) -
      math.sin(lat1) * math.cos(lat2) * math.cos(dLng);

  return (math.atan2(y, x) * 180 / math.pi + 360) % 360;
}

double _rad(double degrees) => degrees * math.pi / 180;
