import 'package:flutter/material.dart' hide Text;
import 'package:provider/provider.dart';
import '../../core/i18n/tr_text.dart';

import '../../core/theme/app_colors.dart';
import '../../core/utils/format.dart';
import '../../core/widgets/m_badge.dart';
import '../../core/widgets/m_card.dart';
import '../../core/widgets/m_header.dart';
import '../../state/attendance_state.dart';
import '../../state/auth_state.dart';
import '../../state/leave_state.dart';
import '../../state/notification_state.dart';
import '../attendance/history_screen.dart';
import '../holidays/holidays_screen.dart';
import '../leave/leave_request_screen.dart';
import '../notifications/notifications_screen.dart';
import '../permissions/permissions_screen.dart';

class HomeScreen extends StatelessWidget {
  const HomeScreen({super.key, required this.onNavigateTab});

  final ValueChanged<int> onNavigateTab;

  @override
  Widget build(BuildContext context) {
    final employee = context.watch<AuthState>().employee;
    final attendance = context.watch<AttendanceState>();
    final leave = context.watch<LeaveState>();
    final notifications = context.watch<NotificationState>();
    final record = attendance.today?.record;

    return RefreshIndicator(
      color: AppColors.brand500,
      onRefresh: () async {
        await Future.wait([
          attendance.load(),
          leave.load(),
          notifications.load(),
        ]);
      },
      child: ListView(
        padding: EdgeInsets.zero,
        children: [
          MHeader(
            padding: const EdgeInsets.fromLTRB(18, 12, 18, 18),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Row(
                  children: [
                    MAvatar(
                      text: employee?.initial ?? 'م',
                      size: 44,
                      color: Colors.white24,
                      textColor: Colors.white,
                    ),
                    const SizedBox(width: 10),
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(
                            DateTime.now().hour < 12
                                ? 'صباح الخير'
                                : 'مساء الخير',
                            style: const TextStyle(
                              fontSize: 11.5,
                              color: Colors.white54,
                            ),
                          ),
                          Text(
                            employee?.name ?? '—',
                            maxLines: 1,
                            overflow: TextOverflow.ellipsis,
                            style: const TextStyle(
                              fontSize: 15,
                              fontWeight: FontWeight.w800,
                              color: Colors.white,
                            ),
                          ),
                        ],
                      ),
                    ),
                    MIconButton(
                      icon: notifications.unread > 0
                          ? Icons.notifications_rounded
                          : Icons.notifications_none_rounded,
                      count: notifications.unread,
                      onTap: () async {
                        await Navigator.of(context).push(
                          MaterialPageRoute(
                            builder: (_) => const NotificationsScreen(),
                          ),
                        );
                        if (context.mounted) await notifications.load();
                      },
                    ),
                  ],
                ),
                const SizedBox(height: 8),
                Row(
                  children: [
                    const Icon(
                      Icons.place_outlined,
                      size: 13,
                      color: Colors.white38,
                    ),
                    const SizedBox(width: 4),
                    Expanded(
                      child: Text(
                        '${formatWeekday(DateTime.now())} · ${employee?.workLocation?.name ?? 'بدون موقع'}',
                        style: const TextStyle(
                          fontSize: 11,
                          color: Colors.white54,
                        ),
                      ),
                    ),
                  ],
                ),
                const SizedBox(height: 14),
                _TodayCard(
                  attendance: attendance,
                  onOpenAttendance: () => onNavigateTab(2),
                ),
              ],
            ),
          ),
          Padding(
            padding: const EdgeInsets.fromLTRB(16, 16, 16, 28),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                MSectionHeader(
                  title: 'ملخص الشهر',
                  action: 'سجل الحضور',
                  onAction: () => Navigator.of(context).push(
                    MaterialPageRoute(builder: (_) => const HistoryScreen()),
                  ),
                ),
                Row(
                  children: [
                    Expanded(
                      child: _SummaryTile(
                        label: 'أيام الحضور',
                        value:
                            '${attendance.history.where((r) => r.checkIn != null).length}',
                        unit: 'يوم',
                      ),
                    ),
                    const SizedBox(width: 8),
                    Expanded(
                      child: _SummaryTile(
                        label: 'ساعات العمل',
                        value: numberLabel(
                          attendance.history.fold<double>(
                            0,
                            (sum, r) => sum + r.workedMinutes / 60,
                          ),
                        ),
                        unit: 'س',
                      ),
                    ),
                    const SizedBox(width: 8),
                    Expanded(
                      child: _SummaryTile(
                        label: 'التأخير',
                        value:
                            '${attendance.history.fold<int>(0, (sum, r) => sum + r.lateMinutes)}',
                        unit: 'د',
                      ),
                    ),
                  ],
                ),
                const SizedBox(height: 18),
                const MSectionHeader(title: 'اختصارات سريعة'),
                Row(
                  children: [
                    Expanded(
                      child: _QuickAction(
                        icon: Icons.fingerprint_rounded,
                        label: 'تسجيل الحضور',
                        tone: AppColors.success600,
                        onTap: () => onNavigateTab(2),
                      ),
                    ),
                    const SizedBox(width: 8),
                    Expanded(
                      child: _QuickAction(
                        icon: Icons.event_note_outlined,
                        label: 'طلب إجازة',
                        tone: AppColors.brand600,
                        onTap: () => Navigator.of(context).push(
                          MaterialPageRoute(
                            builder: (_) => const LeaveRequestScreen(),
                          ),
                        ),
                      ),
                    ),
                  ],
                ),
                const SizedBox(height: 8),
                Row(
                  children: [
                    Expanded(
                      child: _QuickAction(
                        icon: Icons.history_rounded,
                        label: 'سجل الحضور',
                        tone: AppColors.info600,
                        onTap: () => Navigator.of(context).push(
                          MaterialPageRoute(
                            builder: (_) => const HistoryScreen(),
                          ),
                        ),
                      ),
                    ),
                    const SizedBox(width: 8),
                    Expanded(
                      child: _QuickAction(
                        icon: Icons.beach_access_outlined,
                        label: 'العطلات الرسمية',
                        tone: AppColors.warning600,
                        onTap: () => Navigator.of(context).push(
                          MaterialPageRoute(
                            builder: (_) => const HolidaysScreen(),
                          ),
                        ),
                      ),
                    ),
                  ],
                ),
                const SizedBox(height: 8),
                Row(
                  children: [
                    Expanded(
                      child: _QuickAction(
                        icon: Icons.badge_outlined,
                        label: 'أذوناتي',
                        tone: AppColors.brand600,
                        onTap: () => Navigator.of(context).push(
                          MaterialPageRoute(
                            builder: (_) => const PermissionsScreen(),
                          ),
                        ),
                      ),
                    ),
                    const SizedBox(width: 8),
                    Expanded(
                      child: _QuickAction(
                        icon: Icons.person_outline_rounded,
                        label: 'ملفي الشخصي',
                        tone: AppColors.ink600,
                        onTap: () => onNavigateTab(4),
                      ),
                    ),
                  ],
                ),
                if (attendance.today?.todayPermissions.isNotEmpty ?? false) ...[
                  const SizedBox(height: 16),
                  MCard(
                    color: AppColors.brand50,
                    borderColor: AppColors.brand100,
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        const Row(
                          children: [
                            Icon(
                              Icons.badge_outlined,
                              size: 17,
                              color: AppColors.brand600,
                            ),
                            SizedBox(width: 7),
                            Text(
                              'أذونات معتمدة اليوم',
                              style: TextStyle(
                                fontSize: 12,
                                fontWeight: FontWeight.w800,
                                color: AppColors.brand700,
                              ),
                            ),
                          ],
                        ),
                        const SizedBox(height: 8),
                        ...attendance.today!.todayPermissions.map(
                          (permission) => Padding(
                            padding: const EdgeInsets.only(bottom: 4),
                            child: Row(
                              children: [
                                Expanded(
                                  child: Text(
                                    permission.type,
                                    style: const TextStyle(
                                      fontSize: 11,
                                      color: AppColors.brand700,
                                    ),
                                  ),
                                ),
                                Text(
                                  '${permission.window} · ${permission.minutes}د',
                                  style: const TextStyle(
                                    fontSize: 10.5,
                                    fontWeight: FontWeight.w700,
                                    color: AppColors.brand600,
                                  ),
                                ),
                              ],
                            ),
                          ),
                        ),
                      ],
                    ),
                  ),
                ],
                const SizedBox(height: 18),
                MSectionHeader(
                  title: 'رصيد الإجازات',
                  action: 'التفاصيل',
                  onAction: () => onNavigateTab(3),
                ),
                if (leave.balances.isEmpty)
                  const MEmpty(
                    icon: Icons.beach_access_outlined,
                    text: 'لا توجد أرصدة مسجّلة بعد',
                  )
                else
                  ...leave.balances
                      .take(3)
                      .map(
                        (balance) => Padding(
                          padding: const EdgeInsets.only(bottom: 8),
                          child: MCard(
                            padding: const EdgeInsets.symmetric(
                              horizontal: 14,
                              vertical: 12,
                            ),
                            child: Row(
                              children: [
                                Container(
                                  width: 36,
                                  height: 36,
                                  decoration: BoxDecoration(
                                    color: AppColors.brand100,
                                    borderRadius: BorderRadius.circular(11),
                                  ),
                                  child: const Icon(
                                    Icons.event_available_outlined,
                                    size: 18,
                                    color: AppColors.brand600,
                                  ),
                                ),
                                const SizedBox(width: 10),
                                Expanded(
                                  child: Column(
                                    crossAxisAlignment:
                                        CrossAxisAlignment.start,
                                    children: [
                                      Text(
                                        balance.type,
                                        style: const TextStyle(
                                          fontSize: 12.5,
                                          fontWeight: FontWeight.w700,
                                        ),
                                      ),
                                      const SizedBox(height: 4),
                                      ClipRRect(
                                        borderRadius: BorderRadius.circular(99),
                                        child: LinearProgressIndicator(
                                          value: balance.usedRatio,
                                          minHeight: 5,
                                          backgroundColor: AppColors.ink100,
                                          valueColor:
                                              const AlwaysStoppedAnimation(
                                                AppColors.brand400,
                                              ),
                                        ),
                                      ),
                                    ],
                                  ),
                                ),
                                const SizedBox(width: 12),
                                Column(
                                  crossAxisAlignment: CrossAxisAlignment.end,
                                  children: [
                                    Text(
                                      numberLabel(balance.balanceDays),
                                      style: const TextStyle(
                                        fontSize: 15,
                                        fontWeight: FontWeight.w800,
                                      ),
                                    ),
                                    const Text(
                                      'يوم متبقٍ',
                                      style: TextStyle(
                                        fontSize: 10,
                                        color: AppColors.ink400,
                                      ),
                                    ),
                                  ],
                                ),
                              ],
                            ),
                          ),
                        ),
                      ),
                if (record != null) ...[
                  const SizedBox(height: 18),
                  const MSectionHeader(title: 'تسجيل اليوم'),
                  MCard(
                    child: Column(
                      children: [
                        MKeyValue(
                          label: 'الحضور',
                          value: formatTime(record.checkIn),
                        ),
                        MKeyValue(
                          label: 'الانصراف',
                          value: formatTime(record.checkOut),
                        ),
                        MKeyValue(
                          label: 'ساعات العمل',
                          value: minutesLabel(record.workedMinutes),
                        ),
                        MKeyValue(
                          label: 'المسافة عند الحضور',
                          value: record.checkInDistanceM == null
                              ? '—'
                              : '${record.checkInDistanceM} م',
                        ),
                      ],
                    ),
                  ),
                ],
              ],
            ),
          ),
        ],
      ),
    );
  }
}

class _TodayCard extends StatelessWidget {
  const _TodayCard({required this.attendance, required this.onOpenAttendance});

  final AttendanceState attendance;
  final VoidCallback onOpenAttendance;

  @override
  Widget build(BuildContext context) {
    final record = attendance.today?.record;
    final checkedIn = attendance.isCheckedIn;
    final checkedOut = record?.checkOut != null;

    final (title, subtitle, tone) = switch ((checkedIn, checkedOut)) {
      (true, _) => (
        'أنت في الدوام الآن',
        'بداية الدوام ${formatTime(record?.checkIn)}',
        BadgeTone.success,
      ),
      (false, true) => (
        'انتهى دوامك اليوم',
        'إجمالي العمل ${minutesLabel(record?.workedMinutes ?? 0)}',
        BadgeTone.info,
      ),
      _ => (
        'لم تسجل الحضور بعد',
        'سيتم التحقق من موقعك على الخادم',
        BadgeTone.warning,
      ),
    };

    return MCard(
      padding: const EdgeInsets.all(13),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Container(
                width: 40,
                height: 40,
                decoration: BoxDecoration(
                  color: tone == BadgeTone.success
                      ? AppColors.success100
                      : AppColors.warning100,
                  borderRadius: BorderRadius.circular(12),
                ),
                child: Icon(
                  tone == BadgeTone.success
                      ? Icons.verified_user_outlined
                      : Icons.schedule_rounded,
                  size: 20,
                  color: tone == BadgeTone.success
                      ? AppColors.success600
                      : AppColors.warning600,
                ),
              ),
              const SizedBox(width: 10),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      title,
                      style: const TextStyle(
                        fontSize: 13,
                        fontWeight: FontWeight.w800,
                      ),
                    ),
                    const SizedBox(height: 2),
                    Text(
                      subtitle,
                      style: const TextStyle(
                        fontSize: 11,
                        color: AppColors.ink400,
                      ),
                    ),
                  ],
                ),
              ),
              MBadge(
                checkedIn
                    ? 'داخل الدوام'
                    : (checkedOut ? 'منتهي' : 'قيد الانتظار'),
                tone: tone,
              ),
            ],
          ),
          const Divider(height: 20),
          Row(
            children: [
              const Text(
                'الوقت الحالي',
                style: TextStyle(fontSize: 11.5, color: AppColors.ink500),
              ),
              const Spacer(),
              Text(
                formatTime(DateTime.now()),
                style: const TextStyle(
                  fontSize: 15,
                  fontWeight: FontWeight.w800,
                ),
              ),
              const SizedBox(width: 8),
              if (record != null && record.lateMinutes > 0)
                Text(
                  'تأخير ${record.lateMinutes} د',
                  style: const TextStyle(
                    fontSize: 11,
                    color: AppColors.warning600,
                  ),
                ),
            ],
          ),
          const SizedBox(height: 10),
          SizedBox(
            width: double.infinity,
            child: FilledButton.icon(
              onPressed: checkedOut ? null : onOpenAttendance,
              style: FilledButton.styleFrom(
                backgroundColor: checkedIn
                    ? AppColors.info500
                    : AppColors.success500,
                minimumSize: const Size.fromHeight(40),
              ),
              icon: Icon(
                checkedIn ? Icons.logout_rounded : Icons.fingerprint_rounded,
                size: 18,
              ),
              label: Text(
                checkedOut
                    ? 'تم إنهاء الدوام اليوم'
                    : (checkedIn ? 'تسجيل الانصراف' : 'تسجيل الحضور الآن'),
                style: const TextStyle(fontSize: 13),
              ),
            ),
          ),
        ],
      ),
    );
  }
}

class _SummaryTile extends StatelessWidget {
  const _SummaryTile({
    required this.label,
    required this.value,
    required this.unit,
  });

  final String label;
  final String value;
  final String unit;

  @override
  Widget build(BuildContext context) {
    return MCard(
      padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 10),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(
            label,
            style: const TextStyle(fontSize: 10.5, color: AppColors.ink400),
          ),
          const SizedBox(height: 3),
          RichText(
            textDirection: Directionality.of(context),
            text: TextSpan(
              children: [
                TextSpan(
                  text: value,
                  style: const TextStyle(
                    fontSize: 17,
                    fontWeight: FontWeight.w800,
                    color: AppColors.ink900,
                  ),
                ),
                TextSpan(
                  text: ' $unit',
                  style: const TextStyle(
                    fontSize: 10,
                    fontWeight: FontWeight.w600,
                    color: AppColors.ink400,
                  ),
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }
}

class _QuickAction extends StatelessWidget {
  const _QuickAction({
    required this.icon,
    required this.label,
    required this.tone,
    required this.onTap,
  });

  final IconData icon;
  final String label;
  final Color tone;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    return MCard(
      onTap: onTap,
      padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 12),
      child: Row(
        children: [
          Container(
            width: 34,
            height: 34,
            decoration: BoxDecoration(
              color: tone.withValues(alpha: 0.10),
              borderRadius: BorderRadius.circular(10),
            ),
            child: Icon(icon, size: 17, color: tone),
          ),
          const SizedBox(width: 9),
          Expanded(
            child: Text(
              label,
              style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w700),
            ),
          ),
          const Icon(
            Icons.chevron_left_rounded,
            size: 16,
            color: AppColors.ink300,
          ),
        ],
      ),
    );
  }
}
