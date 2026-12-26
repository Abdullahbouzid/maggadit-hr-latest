import 'package:flutter_test/flutter_test.dart';
import 'package:maggadit_hr/core/utils/geo.dart';

void main() {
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

  test('distanceInMeters is zero for the same point', () {
    expect(
      distanceInMeters(
        fromLat: 32.8872,
        fromLng: 13.1913,
        toLat: 32.8872,
        toLng: 13.1913,
      ),
      0,
    );
  });

  test('bearingDegrees reports north, east and south correctly', () {
    expect(
      bearingDegrees(
        fromLat: 32.8872,
        fromLng: 13.1913,
        toLat: 32.8873,
        toLng: 13.1913,
      ),
      closeTo(0, 0.5),
    );
    expect(
      bearingDegrees(
        fromLat: 32.8872,
        fromLng: 13.1913,
        toLat: 32.8872,
        toLng: 13.1915,
      ),
      closeTo(90, 0.5),
    );
    expect(
      bearingDegrees(
        fromLat: 32.8872,
        fromLng: 13.1913,
        toLat: 32.8871,
        toLng: 13.1913,
      ),
      closeTo(180, 0.5),
    );
  });
}
