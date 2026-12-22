import 'package:flutter_test/flutter_test.dart';
import 'package:maggadit_hr/models/hr_models.dart';

void main() {
  test('AttendancePermissionItem parses nested type and window', () {
    final item = AttendancePermissionItem.fromJson({
      'id': 7,
      'type': {'id': 2, 'name_ar': 'إذن خروج مبكر'},
      'work_date': '2026-12-13',
      'from_time': '15:00',
      'to_time': '16:00',
      'minutes': 60,
      'reason': 'مراجعة طبية',
      'status': 'approved',
      'status_label': 'معتمد',
    });

    expect(item.id, 7);
    expect(item.type, 'إذن خروج مبكر');
    expect(item.window, '15:00 - 16:00');
    expect(item.minutes, 60);
    expect(item.isApproved, isTrue);
    expect(item.canCancel, isTrue);
  });

  test('AttendanceToday exposes approved permits for today', () {
    final today = AttendanceToday.fromJson({
      'is_checked_in': false,
      'today_permissions': [
        {
          'id': 3,
          'type': 'إذن تأخير صباحي',
          'from_time': '08:00',
          'to_time': '08:45',
          'minutes': 45,
        },
      ],
    });

    expect(today.todayPermissions, hasLength(1));
    expect(today.todayPermissions.first.window, '08:00 - 08:45');
    expect(today.todayPermissions.first.minutes, 45);
  });

  test('AttendanceRecord keeps permission minutes from the API', () {
    final record = AttendanceRecord.fromJson({
      'id': 11,
      'work_date': '2026-12-13',
      'late_minutes': 0,
      'permission_minutes': 45,
      'permission_justified_minutes': 45,
    });

    expect(record.permissionMinutes, 45);
    expect(record.permissionJustifiedMinutes, 45);
  });

  test('AttendancePermissionTypeOption reads limits', () {
    final type = AttendancePermissionTypeOption.fromJson({
      'id': 1,
      'code': 'late-arrival',
      'name_ar': 'إذن تأخير صباحي',
      'requires_approval': true,
      'max_minutes_per_request': 120,
      'max_per_month': 3,
    });

    expect(type.maxMinutesPerRequest, 120);
    expect(type.maxPerMonth, 3);
    expect(type.requiresApproval, isTrue);
  });
}
