import 'package:flutter_test/flutter_test.dart';
import 'package:maggadit_hr/core/utils/geo.dart';

void main() {
  const square = [
    [32.8860, 13.1900],
    [32.8860, 13.1926],
    [32.8884, 13.1926],
    [32.8884, 13.1900],
  ];

  test('pointInPolygon detects points inside and outside', () {
    expect(pointInPolygon(lat: 32.8872, lng: 13.1913, polygon: square), isTrue);
    expect(pointInPolygon(lat: 32.8872, lng: 13.1950, polygon: square), isFalse);
    expect(pointInPolygon(lat: 32.8800, lng: 13.1913, polygon: square), isFalse);
  });

  test('pointInPolygon rejects degenerate polygons', () {
    expect(
      pointInPolygon(lat: 32.8872, lng: 13.1913, polygon: const [
        [32.8860, 13.1900],
        [32.8860, 13.1926],
      ]),
      isFalse,
    );
    expect(pointInPolygon(lat: 32.8872, lng: 13.1913, polygon: const []), isFalse);
  });

  test('distanceInMeters matches the server haversine formula', () {
    final distance = distanceInMeters(
      fromLat: 32.8872,
      fromLng: 13.1913,
      toLat: 32.8874,
      toLng: 13.1915,
    );

    expect(distance, greaterThan(15));
    expect(distance, lessThan(40));
  });
}
