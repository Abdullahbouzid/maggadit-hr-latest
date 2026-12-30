import 'package:flutter/material.dart' hide Text;
import 'package:provider/provider.dart';

import '../../core/i18n/tr_text.dart';

import '../../core/api/api_exception.dart';
import '../../core/theme/app_colors.dart';
import '../../core/utils/format.dart';
import '../../core/widgets/m_badge.dart';
import '../../core/widgets/m_card.dart';
import '../../core/widgets/m_header.dart';
import '../../core/widgets/geofence_map.dart';
import '../../models/hr_models.dart';
import '../../state/attendance_state.dart';
import 'missed_checkout_card.dart';

class AttendanceScreen extends StatefulWidget {
  const AttendanceScreen({super.key});

  @override
  State<AttendanceScreen> createState() => _AttendanceScreenState();
}

class _AttendanceScreenState extends State<AttendanceScreen> {
  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback((_) {
      final state = context.read<AttendanceState>();
      if (state.today == null && !state.loading) {
        state.load();
      }
    });
  }

  Future<void> _punch({required bool checkOut}) async {
    final state = context.read<AttendanceState>();
    try {
      final message = checkOut ? await state.checkOut() : await state.checkIn();
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text(message), backgroundColor: AppColors.success600),
      );
      if (!checkOut) await _promptMissedCheckoutIfNeeded();
    } on ApiException catch (e) {
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(e.message),
          backgroundColor: AppColors.danger600,
        ),
      );
      await state.load();
      if (!checkOut && e.reason == 'missing_previous_checkout') {
        await _promptMissedCheckoutIfNeeded();
      }
    }
  }

  /// A previous day was left without a check-out: ask for the exit time right
  /// after the new check-in so the record can be settled.
  Future<void> _promptMissedCheckoutIfNeeded() async {
    final state = context.read<AttendanceState>();
    final pending = state.pendingMissedCheckout;
    if (pending == null || !pending.needsClaim) return;
    if (!mounted) return;
    await Future<void>.delayed(const Duration(milliseconds: 350));
    if (!mounted) return;
    await _openMissedCheckoutSheet();
  }

  Future<void> _openMissedCheckoutSheet() async {
    final info = context.read<AttendanceState>().pendingMissedCheckout;
    if (info == null) return;
    await showMissedCheckoutSheet(context, info: info);
  }

  @override
  Widget build(BuildContext context) {
    final state = context.watch<AttendanceState>();
    final location = state.workLocation;
    final record = state.today?.record;
    final inside = state.insideGeofence;
    final hasFix = state.deviceLocation != null;
    final distance = state.distanceMeters.round();
    final radius = location?.radiusM ?? 0;

    final canCheckIn =
        inside && !state.isCheckedIn && record?.checkOut == null && !state.busy;
    final canCheckOut =
        state.isCheckedIn &&
        (inside || !(state.today?.requiresGeofenceCheckout ?? true)) &&
        !state.busy;

    return Scaffold(
      body: ListView(
        padding: EdgeInsets.zero,
        children: [
          MHeader(
            title: 'تسجيل الحضور والانصراف',
            subtitle: location?.name ?? 'جارٍ تحميل موقع العمل…',
            trailing: MIconButton(
              icon: Icons.refresh_rounded,
              onTap: state.load,
            ),
          ),
          Padding(
            padding: const EdgeInsets.fromLTRB(16, 16, 16, 28),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                if (state.loading)
                  const Padding(
                    padding: EdgeInsets.symmetric(vertical: 60),
                    child: Center(
                      child: CircularProgressIndicator(
                        color: AppColors.brand500,
                      ),
                    ),
                  )
                else ...[
                  if (state.pendingMissedCheckout != null) ...[
                    MissedCheckoutCard(
                      info: state.pendingMissedCheckout!,
                      onClaim: _openMissedCheckoutSheet,
                    ),
                    const SizedBox(height: 12),
                  ],
                  MCard(
                    padding: const EdgeInsets.all(12),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Row(
                          children: [
                            const Text(
                              'النطاق الجغرافي',
                              style: TextStyle(
                                fontSize: 12.5,
                                fontWeight: FontWeight.w700,
                              ),
                            ),
                            const Spacer(),
                            MBadge(
                              !hasFix
                                  ? 'بانتظار الموقع'
                                  : (inside ? 'داخل النطاق' : 'خارج النطاق'),
                              tone: !hasFix
                                  ? BadgeTone.neutral
                                  : (inside
                                        ? BadgeTone.success
                                        : BadgeTone.danger),
                            ),
                          ],
                        ),
                        const SizedBox(height: 10),
                        GeofenceMap(
                          radiusM: radius,
                          distanceM: hasFix ? distance : 0,
                          bearingDeg: state.bearingFromLocation,
                          accuracyM: state.deviceLocation?.accuracy ?? 0,
                          inside: inside,
                          hasFix: hasFix,
                        ),
                        const SizedBox(height: 12),
                        Row(
                          children: [
                            Expanded(
                              child: _Metric(
                                label: 'المسافة عن المركز',
                                value: hasFix ? '$distance م' : '—',
                                tone: !hasFix
                                    ? null
                                    : (inside
                                          ? AppColors.success600
                                          : AppColors.danger600),
                              ),
                            ),
                            Expanded(
                              child: _Metric(
                                label: 'نطاق السماح',
                                value: '$radius م'
                                    '${state.accuracySlack > 0 ? ' +${state.accuracySlack.round()}' : ''}',
                              ),
                            ),
                            Expanded(
                              child: _Metric(
                                label: 'دقة GPS / الحد',
                                value:
                                    '${state.deviceLocation?.accuracy.round() ?? '—'}'
                                    ' / ${state.maxAccuracyM.round()} م',
                                tone: state.accuracyPoor
                                    ? AppColors.warning600
                                    : null,
                              ),
                            ),
                          ],
                        ),
                        if (!inside) ...[
                          const SizedBox(height: 10),
                          Container(
                            padding: const EdgeInsets.all(10),
                            decoration: BoxDecoration(
                              color: AppColors.danger100,
                              borderRadius: BorderRadius.circular(10),
                            ),
                            child: Row(
                              children: [
                                const Icon(
                                  Icons.error_outline_rounded,
                                  size: 16,
                                  color: AppColors.danger600,
                                ),
                                const SizedBox(width: 7),
                                Expanded(
                                  child: Text(
                                    'أنت خارج نطاق العمل بمسافة ${state.outsideByMeters} متر. اقترب من الموقع لتفعيل زر التسجيل.',
                                    style: const TextStyle(
                                      fontSize: 11,
                                      color: AppColors.danger600,
                                      height: 1.5,
                                    ),
                                  ),
                                ),
                              ],
                            ),
                          ),
                        ],
                        if (state.error != null) ...[
                          const SizedBox(height: 10),
                          Container(
                            padding: const EdgeInsets.all(10),
                            decoration: BoxDecoration(
                              color: AppColors.warning100,
                              borderRadius: BorderRadius.circular(10),
                            ),
                            child: Row(
                              children: [
                                const Icon(
                                  Icons.gps_off_rounded,
                                  size: 16,
                                  color: AppColors.warning600,
                                ),
                                const SizedBox(width: 7),
                                Expanded(
                                  child: Text(
                                    state.error!,
                                    style: const TextStyle(
                                      fontSize: 11,
                                      color: AppColors.warning600,
                                      height: 1.5,
                                    ),
                                  ),
                                ),
                                TextButton(
                                  onPressed: state.refreshLocation,
                                  child: const Text(
                                    'إعادة المحاولة',
                                    style: TextStyle(fontSize: 11),
                                  ),
                                ),
                              ],
                            ),
                          ),
                        ],
                        if (state.accuracyPoor) ...[
                          const SizedBox(height: 10),
                          Container(
                            padding: const EdgeInsets.all(10),
                            decoration: BoxDecoration(
                              color: AppColors.warning100,
                              borderRadius: BorderRadius.circular(10),
                            ),
                            child: Row(
                              children: [
                                const Icon(
                                  Icons.my_location_rounded,
                                  size: 16,
                                  color: AppColors.warning600,
                                ),
                                const SizedBox(width: 7),
                                Expanded(
                                  child: Text(
                                    'دقة GPS الحالية '
                                    '${state.deviceLocation?.accuracy.round()} م '
                                    'وأعلى من الحد المسموح '
                                    '${state.maxAccuracyM.round()} م. '
                                    'اقترب من نافذة أو اخرج لمكان مفتوح قبل التسجيل.',
                                    style: const TextStyle(
                                      fontSize: 11,
                                      color: AppColors.warning600,
                                      height: 1.5,
                                    ),
                                  ),
                                ),
                              ],
                            ),
                          ),
                        ],
                      ],
                    ),
                  ),
                  if (state.allowedLocations.length > 1) ...[
                    const SizedBox(height: 14),
                    MCard(
                      padding: const EdgeInsets.all(12),
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          const Text(
                            'مواقع العمل المسندة',
                            style: TextStyle(
                              fontSize: 12.5,
                              fontWeight: FontWeight.w700,
                            ),
                          ),
                          const SizedBox(height: 4),
                          const Text(
                            'اختر الموقع الذي تقف فيه الآن. لا يمكن البصم إلا من داخل نطاق الموقع المحدد.',
                            style: TextStyle(
                              fontSize: 10.5,
                              color: AppColors.ink400,
                              height: 1.5,
                            ),
                          ),
                          const SizedBox(height: 10),
                          for (final item in state.allowedLocations)
                            _LocationOption(
                              location: item,
                              selected: item.id == location?.id,
                              inside: state.isInsideLocation(item),
                              distanceM: state.distanceToLocation(item),
                              onTap: () => state.selectLocation(item.id),
                            ),
                        ],
                      ),
                    ),
                  ],
                  const SizedBox(height: 14),
                  Row(
                    children: [
                      Expanded(
                        child: SizedBox(
                          height: 52,
                          child: FilledButton.icon(
                            onPressed: canCheckIn
                                ? () => _punch(checkOut: false)
                                : null,
                            style: FilledButton.styleFrom(
                              backgroundColor: AppColors.success500,
                              disabledBackgroundColor: AppColors.ink200,
                            ),
                            icon: state.busy
                                ? const SizedBox.shrink()
                                : const Icon(
                                    Icons.fingerprint_rounded,
                                    size: 20,
                                  ),
                            label: Text(
                              state.isCheckedIn
                                  ? 'الحضور مسجّل'
                                  : 'تسجيل الحضور',
                            ),
                          ),
                        ),
                      ),
                      const SizedBox(width: 10),
                      Expanded(
                        child: SizedBox(
                          height: 52,
                          child: FilledButton.icon(
                            onPressed: canCheckOut
                                ? () => _punch(checkOut: true)
                                : null,
                            style: FilledButton.styleFrom(
                              backgroundColor: AppColors.brand700,
                              disabledBackgroundColor: AppColors.ink200,
                            ),
                            icon: const Icon(Icons.logout_rounded, size: 19),
                            label: Text(
                              record?.checkOut != null
                                  ? 'الانصراف مسجّل'
                                  : 'تسجيل الانصراف',
                            ),
                          ),
                        ),
                      ),
                    ],
                  ),
                  const SizedBox(height: 16),
                  if (record != null) ...[
                    const MSectionHeader(title: 'سجل اليوم'),
                    MCard(
                      child: Column(
                        children: [
                          Row(
                            children: [
                              MBadge(
                                record.statusLabel,
                                tone: attendanceTone(record.status),
                              ),
                              const Spacer(),
                              Text(
                                formatDate(record.workDate),
                                style: const TextStyle(
                                  fontSize: 11,
                                  color: AppColors.ink400,
                                ),
                              ),
                            ],
                          ),
                          const Divider(height: 20),
                          MKeyValue(
                            label: 'وقت الحضور',
                            value: formatTime(record.checkIn),
                          ),
                          MKeyValue(
                            label: 'وقت الانصراف',
                            value: formatTime(record.checkOut),
                          ),
                          MKeyValue(
                            label: 'ساعات العمل',
                            value: minutesLabel(record.workedMinutes),
                          ),
                          MKeyValue(
                            label: 'دقائق التأخير',
                            value: minutesLabel(record.lateMinutes),
                            valueColor: record.lateMinutes > 0
                                ? AppColors.warning600
                                : null,
                          ),
                          MKeyValue(
                            label: 'العمل الإضافي',
                            value: minutesLabel(record.overtimeMinutes),
                            valueColor: record.overtimeMinutes > 0
                                ? AppColors.success600
                                : null,
                          ),
                          MKeyValue(
                            label: 'المسافة عند الحضور',
                            value: record.checkInDistanceM == null
                                ? '—'
                                : '${record.checkInDistanceM} م',
                          ),
                          if (record.isManual)
                            const MKeyValue(
                              label: 'طريقة التسجيل',
                              value: 'تسجيل يدوي من الإدارة',
                            ),
                        ],
                      ),
                    ),
                  ] else
                    const MEmpty(
                      icon: Icons.event_busy_outlined,
                      text: 'لا يوجد تسجيل حضور لهذا اليوم',
                      hint: 'اضغط «تسجيل الحضور» بعد التأكد من وجودك داخل نطاق موقع العمل',
                    ),
                  const SizedBox(height: 14),
                  Container(
                    padding: const EdgeInsets.all(12),
                    decoration: BoxDecoration(
                      color: AppColors.brand50,
                      borderRadius: BorderRadius.circular(12),
                      border: Border.all(color: AppColors.brand100),
                    ),
                    child: Row(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        const Icon(
                          Icons.shield_outlined,
                          size: 17,
                          color: AppColors.brand600,
                        ),
                        const SizedBox(width: 8),
                        const Expanded(
                          child: Text(
                            'يُحسب الوقت على الخادم، ويُرفض أي تسجيل خارج النطاق أو بموقع وهمي. محاولات الرفض تُسجَّل للمراجعة الإدارية.',
                            style: TextStyle(
                              fontSize: 10.5,
                              color: AppColors.brand700,
                              height: 1.6,
                            ),
                          ),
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

class _LocationOption extends StatelessWidget {
  const _LocationOption({
    required this.location,
    required this.selected,
    required this.inside,
    required this.distanceM,
    required this.onTap,
  });

  final WorkLocationInfo location;
  final bool selected;
  final bool inside;
  final int distanceM;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.only(bottom: 8),
      child: GestureDetector(
        onTap: onTap,
        child: AnimatedContainer(
          duration: const Duration(milliseconds: 170),
          padding: const EdgeInsets.symmetric(horizontal: 11, vertical: 10),
          decoration: BoxDecoration(
            color: selected ? AppColors.brand50 : AppColors.white,
            borderRadius: BorderRadius.circular(13),
            border: Border.all(
              color: selected
                  ? (inside ? AppColors.success500 : AppColors.brand400)
                  : AppColors.ink150,
              width: selected ? 1.4 : 1,
            ),
          ),
          child: Row(
            children: [
              Container(
                width: 30,
                height: 30,
                decoration: BoxDecoration(
                  color: inside ? AppColors.success100 : AppColors.ink100,
                  borderRadius: BorderRadius.circular(9),
                ),
                child: Icon(
                  inside ? Icons.my_location_rounded : Icons.place_outlined,
                  size: 15,
                  color: inside ? AppColors.success600 : AppColors.ink400,
                ),
              ),
              const SizedBox(width: 9),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      location.name,
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                      style: const TextStyle(
                        fontSize: 12,
                        fontWeight: FontWeight.w700,
                      ),
                    ),
                    const SizedBox(height: 2),
                    Text(
                      'نطاق ${location.radiusM} م · $distanceM م عن المركز',
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                      style: const TextStyle(
                        fontSize: 9.8,
                        color: AppColors.ink400,
                      ),
                    ),
                  ],
                ),
              ),
              const SizedBox(width: 6),
              MBadge(
                inside ? 'داخل النطاق' : 'خارج النطاق',
                tone: inside ? BadgeTone.success : BadgeTone.danger,
              ),
              if (selected) ...[
                const SizedBox(width: 6),
                const Icon(
                  Icons.check_circle_rounded,
                  size: 16,
                  color: AppColors.brand600,
                ),
              ],
            ],
          ),
        ),
      ),
    );
  }
}

class _Metric extends StatelessWidget {
  const _Metric({required this.label, required this.value, this.tone});

  final String label;
  final String value;
  final Color? tone;

  @override
  Widget build(BuildContext context) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.center,
      children: [
        Text(
          label,
          style: const TextStyle(fontSize: 9.5, color: AppColors.ink400),
        ),
        const SizedBox(height: 3),
        Text(
          value,
          style: TextStyle(
            fontSize: 13.5,
            fontWeight: FontWeight.w800,
            color: tone ?? AppColors.ink900,
          ),
        ),
      ],
    );
  }
}
