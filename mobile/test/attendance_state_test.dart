import 'dart:convert';

import 'package:flutter_test/flutter_test.dart';
import 'package:http/http.dart' as http;
import 'package:http/testing.dart';
import 'package:maggadit_hr/core/api/api_client.dart';
import 'package:maggadit_hr/core/location/location_service.dart';
import 'package:maggadit_hr/repositories/hr_repository.dart';
import 'package:maggadit_hr/state/attendance_state.dart';

const _hq = {
  'id': 1,
  'name': 'المقر الرئيسي',
  'latitude': 32.8872,
  'longitude': 13.1913,
  'radius_m': 100,
  'is_primary': true,
  'max_accuracy_m': 500,
  'accuracy_slack_m': 25,
};

AttendanceState _stateFor(DeviceLocation fix) {
  final client = MockClient((request) async {
    final body = request.url.path.endsWith('/attendance/today')
        ? {
            'data': {
              'record': null,
              'is_checked_in': false,
              'work_location': _hq,
              'work_locations': [_hq],
              'server_time': '2026-12-13T08:00:00+02:00',
              'requires_geofence_checkout': true,
              'today_permissions': <dynamic>[],
            },
          }
        : {'data': <dynamic>[]};

    return http.Response(
      jsonEncode(body),
      200,
      headers: {'content-type': 'application/json'},
    );
  });

  final repo = HrRepository(
    ApiClient(baseUrl: 'http://localhost/api/v1', client: client),
  );
  return AttendanceState(repo, LocationService(fixedLocation: fix));
}

void main() {
  test('distance is measured to the site centre, not the fence boundary', () async {
    final state = _stateFor(
      const DeviceLocation(latitude: 32.88762, longitude: 13.19160, accuracy: 12),
    );

    await state.load();

    expect(state.deviceLocation, isNotNull);
    expect(state.distanceMeters, closeTo(53, 12));
    expect(state.insideGeofence, isTrue);
    expect(state.outsideByMeters, 0);
  });

  test('a reading beyond the circle is outside and reports the shortfall', () async {
    final state = _stateFor(
      const DeviceLocation(latitude: 32.8904, longitude: 13.1913, accuracy: 15),
    );

    await state.load();

    expect(state.insideGeofence, isFalse);
    expect(state.distanceMeters, greaterThan(300));
    expect(state.outsideByMeters, greaterThan(240));
  });
}
