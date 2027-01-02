import 'package:flutter_test/flutter_test.dart';
import 'package:intl/date_symbol_data_local.dart';
import 'package:maggadit_hr/core/utils/format.dart';
import 'package:maggadit_hr/models/hr_models.dart';

void main() {
  setUpAll(() async {
    await initializeDateFormatting('ar');
  });

  group('TodaySchedule', () {
    test('parses the shift payload and computes lateness past grace', () {
      final schedule = TodaySchedule.fromJson({
        'type': 'fixed',
        'is_working_day': true,
        'start_time': '08:00',
        'end_time': '16:00',
        'grace_minutes': 10,
        'break_minutes': 30,
        'daily_minutes': 480,
        'can_check_in': true,
        'late_after': '08:10',
      });

      expect(schedule.shiftLabel, '08:00 – 16:00');
      expect(schedule.isWorkingDay, isTrue);
      expect(schedule.lateMinutesAt(DateTime(2026, 12, 13, 8, 5)), 0);
      expect(schedule.lateMinutesAt(DateTime(2026, 12, 13, 8, 14)), 4);
    });

    test('AttendanceToday tolerates a missing schedule', () {
      final today = AttendanceToday.fromJson({
        'record': null,
        'is_checked_in': false,
        'work_location': {
          'id': 1,
          'name': 'المقر الرئيسي',
          'city': 'طرابلس',
          'address': 'شارع الجمهورية',
          'latitude': 32.8872,
          'longitude': 13.1913,
          'radius_m': 100,
        },
      });

      expect(today.schedule, isNull);
      expect(today.workLocation!.subtitle, 'طرابلس، شارع الجمهورية');
    });
  });

  group('LeaveRequestItem approval flow', () {
    test('parses approval chain and decision metadata', () {
      final request = LeaveRequestItem.fromJson({
        'id': 9,
        'leave_type': 'إجازة سنوية',
        'start_date': '2026-12-18',
        'end_date': '2026-12-22',
        'unit': 'days',
        'days': 5,
        'status': 'rejected',
        'status_label': 'مرفوض',
        'decision_notes': 'تداخل مع فترة إغلاق المخزن',
        'decided_by_name': 'سارة المهدي',
        'decided_at': '2026-12-14T09:30:00Z',
        'has_attachment': true,
        'approvals': [
          {
            'level': 1,
            'status': 'rejected',
            'approver_name': 'سارة المهدي',
            'notes': 'تداخل مع فترة إغلاق المخزن',
            'acted_at': '2026-12-14T09:30:00Z',
          },
        ],
        'submitted_at': '2026-12-13T18:10:00Z',
      });

      expect(request.isRejected, isTrue);
      expect(request.decidedByName, 'سارة المهدي');
      expect(request.hasAttachment, isTrue);
      expect(request.approvals.single.isRejected, isTrue);
      expect(request.approvals.single.approverName, 'سارة المهدي');
      expect(request.decisionNotes, 'تداخل مع فترة إغلاق المخزن');
    });

    test('copyWith keeps the approval chain when cancelling', () {
      final request = LeaveRequestItem.fromJson({
        'id': 3,
        'leave_type': 'إجازة مرضية',
        'start_date': '2026-12-20',
        'end_date': '2026-12-20',
        'status': 'pending',
        'approvals': [
          {'level': 1, 'status': 'pending', 'approver_name': 'المدير المباشر'},
        ],
      });

      final cancelled = request.copyWith(
        status: 'cancelled',
        statusLabel: 'ملغي',
      );

      expect(cancelled.isCancelled, isTrue);
      expect(cancelled.approvals, hasLength(1));
      expect(cancelled.type, 'إجازة مرضية');
    });
  });

  group('leave request helpers', () {
    test('formatDayRange collapses a single-day range', () {
      final day = DateTime(2026, 12, 18);
      expect(formatDayRange(day, day), '18 ديسمبر');
      expect(formatSlashDate(day), '18/12/2026');
    });
  });
}
