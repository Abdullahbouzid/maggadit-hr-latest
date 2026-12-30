import 'dart:convert';

import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:http/http.dart' as http;
import 'package:http/testing.dart';
import 'package:intl/date_symbol_data_local.dart';
import 'package:maggadit_hr/core/api/api_client.dart';
import 'package:maggadit_hr/core/location/location_service.dart';
import 'package:maggadit_hr/features/attendance/missed_checkout_card.dart';
import 'package:maggadit_hr/models/hr_models.dart';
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

Map<String, dynamic> _missed({Map<String, dynamic>? request}) => {
  'record_id': 42,
  'work_date': '2026-03-02',
  'check_in_at': '2026-03-02T08:00:00+02:00',
  'scheduled_end_at': '2026-03-02T16:00:00+02:00',
  'request': request,
};

Map<String, dynamic> _todayPayload({Map<String, dynamic>? request}) => {
  'data': {
    'record': null,
    'is_checked_in': false,
    'work_location': _hq,
    'work_locations': [_hq],
    'server_time': '2026-03-03T08:00:00+02:00',
    'requires_geofence_checkout': true,
    'today_permissions': <dynamic>[],
    'pending_missed_checkout': _missed(request: request),
  },
};

void main() {
  setUpAll(() async {
    TestWidgetsFlutterBinding.ensureInitialized();
    await initializeDateFormatting('ar');
    await initializeDateFormatting('en');
  });

  test('parses a pending missed check-out and suggests the shift end', () {
    final today = AttendanceToday.fromJson(
      (_todayPayload()['data'] as Map<String, dynamic>),
    );
    final missed = today.pendingMissedCheckout!;

    expect(missed.recordId, 42);
    expect(missed.needsClaim, isTrue);
    final expectedEnd = DateTime.parse('2026-03-02T16:00:00+02:00').toLocal();
    expect(missed.suggestedCheckOut.hour, expectedEnd.hour);
    expect(missed.suggestedCheckOut.minute, expectedEnd.minute);
  });

  test('a pending report no longer needs a claim; a rejected one does', () {
    final pending = AttendanceToday.fromJson(
      (_todayPayload(
        request: {
          'id': 9,
          'status': 'pending',
          'claimed_check_out_at': '2026-03-02T16:30:00+02:00',
          'reason': 'نسيت تسجيل الانصراف',
        },
      )['data'] as Map<String, dynamic>),
    ).pendingMissedCheckout!;
    expect(pending.needsClaim, isFalse);
    expect(pending.request!.isPending, isTrue);

    final rejected = AttendanceToday.fromJson(
      (_todayPayload(
        request: {
          'id': 9,
          'status': 'rejected',
          'decision_note': 'الوقت غير دقيق',
        },
      )['data'] as Map<String, dynamic>),
    ).pendingMissedCheckout!;
    expect(rejected.needsClaim, isTrue);
    expect(rejected.request!.decisionNote, 'الوقت غير دقيق');
  });

  test('submitting a report posts the record, time and reason', () async {
    Map<String, dynamic>? posted;
    var submitted = false;

    final client = MockClient((request) async {
      if (request.url.path.endsWith('/attendance/missed-checkout')) {
        posted = jsonDecode(request.body) as Map<String, dynamic>;
        submitted = true;
        return http.Response(
          jsonEncode({'message': 'ok', 'data': {'id': 9, 'status': 'pending'}}),
          201,
          headers: {'content-type': 'application/json'},
        );
      }
      if (request.url.path.endsWith('/attendance/today')) {
        return http.Response(
          jsonEncode(
            _todayPayload(
              request: submitted
                  ? {
                      'id': 9,
                      'status': 'pending',
                      'claimed_check_out_at': '2026-03-02T16:30:00+02:00',
                      'reason': posted!['reason'],
                    }
                  : null,
            ),
          ),
          200,
          headers: {'content-type': 'application/json'},
        );
      }
      return http.Response(
        jsonEncode({'data': <dynamic>[]}),
        200,
        headers: {'content-type': 'application/json'},
      );
    });

    final repo = HrRepository(
      ApiClient(baseUrl: 'http://localhost/api/v1', client: client),
    );
    final state = AttendanceState(
      repo,
      LocationService(
        fixedLocation: const DeviceLocation(
          latitude: 32.88762,
          longitude: 13.19160,
          accuracy: 12,
        ),
      ),
    );

    await state.load();
    expect(state.needsMissedCheckoutClaim, isTrue);

    final message = await state.submitMissedCheckout(
      checkOutTime: '16:30',
      reason: 'نسيت تسجيل الانصراف عند المغادرة',
    );

    expect(message, contains('تم إرسال'));
    expect(posted, {
      'record_id': 42,
      'check_out_time': '16:30',
      'reason': 'نسيت تسجيل الانصراف عند المغادرة',
    });
    expect(state.pendingMissedCheckout!.request!.isPending, isTrue);
    expect(state.needsMissedCheckoutClaim, isFalse);
  });

  testWidgets('card warns and offers the claim action', (tester) async {
    var tapped = 0;

    await tester.pumpWidget(
      MaterialApp(
        home: Scaffold(
          body: MissedCheckoutCard(
            info: AttendanceToday.fromJson(
              (_todayPayload()['data'] as Map<String, dynamic>),
            ).pendingMissedCheckout!,
            onClaim: () => tapped++,
          ),
        ),
      ),
    );

    expect(find.text('لم تسجّل الانصراف'), findsOneWidget);
    await tester.tap(find.text('تسجيل وقت الانصراف'));
    await tester.pump();
    expect(tapped, 1);
  });

  testWidgets('card shows the review state without an action button', (
    tester,
  ) async {
    await tester.pumpWidget(
      MaterialApp(
        home: Scaffold(
          body: MissedCheckoutCard(
            info: AttendanceToday.fromJson(
              (_todayPayload(
                request: {
                  'id': 9,
                  'status': 'pending',
                  'claimed_check_out_at': '2026-03-02T16:30:00+02:00',
                },
              )['data'] as Map<String, dynamic>),
            ).pendingMissedCheckout!,
            onClaim: () {},
          ),
        ),
      ),
    );

    expect(find.text('طلب تسجيل الانصراف قيد المراجعة'), findsOneWidget);
    expect(find.text('تسجيل وقت الانصراف'), findsNothing);
  });
}
