import 'package:flutter_test/flutter_test.dart';
import 'package:maggadit_hr/core/utils/format.dart';
import 'package:maggadit_hr/core/utils/geo.dart';
import 'package:maggadit_hr/models/hr_models.dart';

void main() {
  group('Employee', () {
    test('parses API payload and nested work location', () {
      final employee = Employee.fromJson({
        'id': 7,
        'employee_number': 'MGD-0007',
        'name': 'علي محمد الزوي',
        'department': 'الإنتاج',
        'job_position': 'مشرف خط',
        'daily_hours': 8,
        'work_location': {
          'id': 1,
          'name': 'المقر الرئيسي',
          'latitude': 32.8872,
          'longitude': 13.1913,
          'radius_m': 100,
        },
        'schedule': {'start_time': '07:00', 'end_time': '15:00'},
      });

      expect(employee.employeeNumber, 'MGD-0007');
      expect(employee.initial, 'ع');
      expect(employee.workLocation!.radiusM, 100);
      expect(employee.scheduleStart, '07:00');
    });

    test('survives a missing work location', () {
      final employee = Employee.fromJson({'id': 1, 'employee_number': 'X', 'name': 'سارة'});
      expect(employee.workLocation, isNull);
      expect(employee.dailyHours, 8);
    });
  });

  group('LeaveRequestItem', () {
    test('renders duration for days, half day and hours', () {
      final base = {
        'id': 1,
        'leave_type': 'سنوية',
        'start_date': '2026-12-20',
        'end_date': '2026-12-22',
      };

      expect(LeaveRequestItem.fromJson({...base, 'unit': 'days', 'days': 3}).durationLabel, '3 أيام');
      expect(LeaveRequestItem.fromJson({...base, 'unit': 'days', 'days': 1}).durationLabel, '1 يوم');
      expect(LeaveRequestItem.fromJson({...base, 'unit': 'half_day'}).durationLabel, 'نصف يوم');
      expect(LeaveRequestItem.fromJson({...base, 'unit': 'hours', 'hours': 4}).durationLabel, '4 ساعة');
    });
  });

  group('formatting', () {
    test('minutesLabel splits hours and minutes', () {
      expect(minutesLabel(0), '0 د');
      expect(minutesLabel(45), '45 د');
      expect(minutesLabel(60), '1 س');
      expect(minutesLabel(200), '3 س 20 د');
    });

    test('hoursLabel keeps one decimal only when needed', () {
      expect(hoursLabel(8), '8 س');
      expect(hoursLabel(90.9), '90.9 س');
    });
  });

  group('geofence math', () {
    test('distance between identical points is zero', () {
      expect(
        distanceInMeters(fromLat: 32.8872, fromLng: 13.1913, toLat: 32.8872, toLng: 13.1913),
        closeTo(0, 0.001),
      );
    });

    test('~25 m offset is measured accurately', () {
      final distance = distanceInMeters(fromLat: 32.8872, fromLng: 13.1913, toLat: 32.88742, toLng: 13.19146);
      expect(distance, greaterThan(20));
      expect(distance, lessThan(35));
    });
  });
}
