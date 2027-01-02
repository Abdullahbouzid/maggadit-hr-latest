import 'package:flutter/material.dart' hide Text;
import 'package:provider/provider.dart';

import '../../core/api/api_exception.dart';
import '../../core/i18n/tr_text.dart';
import '../../core/location/location_service.dart';
import '../../core/theme/app_colors.dart';
import '../../core/utils/format.dart';
import '../../core/widgets/geofence_map.dart';
import '../../core/widgets/m_badge.dart';
import '../../core/widgets/m_card.dart';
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
    final today = state.today;
    final record = today?.record;
    final schedule = today?.schedule;
    final now = today?.serverTime?.toLocal() ?? DateTime.now();

    final inside = state.insideGeofence;
    final hasFix = state.deviceLocation != null;
    final distance = state.distanceMeters.round();
    final radius = location?.radiusM ?? 0;
    final accuracy = state.deviceLocation?.accuracy ?? 0;
    final isMock = state.deviceLocation?.isMock ?? false;
    final checkedOut = record?.checkOut != null;
    final requiresGeoOut = today?.requiresGeofenceCheckout ?? true;

    final canCheckIn = inside && !state.isCheckedIn && !checkedOut && !state.busy;
    final canCheckOut =
        state.isCheckedIn && (inside || !requiresGeoOut) && !state.busy;

    final lateMinutes = record?.checkIn != null
        ? record!.lateMinutes
        : (schedule?.lateMinutesAt(now) ?? 0);

    final outsideBlocked = !inside && hasFix && !state.isCheckedIn;
    final mapHeight = !hasFix || outsideBlocked ? 236.0 : 200.0;

    return Scaffold(
      backgroundColor: AppColors.bg,
      body: RefreshIndicator(
        color: AppColors.brand500,
        onRefresh: state.load,
        child: ListView(
          padding: EdgeInsets.zero,
          physics: const AlwaysScrollableScrollPhysics(),
          children: [
            _AttendanceHeader(inside: inside, hasFix: hasFix, now: now),
            _MapSection(
              state: state,
              inside: inside,
              hasFix: hasFix,
              distance: distance,
              radius: radius,
              height: mapHeight,
            ),
            Padding(
              padding: const EdgeInsets.fromLTRB(16, 14, 16, 30),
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
                    if (outsideBlocked) ...[
                      _OutsideAlert(
                        location: location,
                        distance: distance,
                        remaining: state.outsideByMeters,
                        radius: radius,
                      ),
                      const SizedBox(height: 12),
                      _OutsideDetails(
                        accuracy: accuracy,
                        device: state.deviceLocation,
                      ),
                    ] else ...[
                      _LocationCard(
                        location: location,
                        hasFix: hasFix,
                        inside: inside,
                        distance: distance,
                        accuracy: accuracy,
                        shiftLabel: schedule?.shiftLabel ?? '—',
                        lateMinutes: lateMinutes,
                      ),
                    ],
                    if (state.error != null) ...[
                      const SizedBox(height: 10),
                      _WarningBox(
                        icon: Icons.gps_off_rounded,
                        color: AppColors.warning600,
                        background: AppColors.warning100,
                        text: state.error!,
                        actionLabel: 'إعادة المحاولة',
                        onAction: state.refreshLocation,
                      ),
                    ],
                    if (state.accuracyPoor) ...[
                      const SizedBox(height: 10),
                      _WarningBox(
                        icon: Icons.my_location_rounded,
                        color: AppColors.warning600,
                        background: AppColors.warning100,
                        text:
                            'دقة GPS الحالية ${accuracy.round()} م '
                            'وأعلى من الحد المسموح '
                            '${state.maxAccuracyM.round()} م. '
                            'اقترب من نافذة أو اخرج لمكان مفتوح قبل التسجيل.',
                      ),
                    ],
                    const SizedBox(height: 16),
                    Center(
                      child: _PunchButton(
                        checkedIn: state.isCheckedIn,
                        checkedOut: checkedOut,
                        inside: inside,
                        hasFix: hasFix,
                        busy: state.busy,
                        canCheckIn: canCheckIn,
                        canCheckOut: canCheckOut,
                        workedFraction: _workedFraction(state, now, schedule),
                        shiftFraction: _shiftFraction(now, schedule),
                        timeLabel: formatTime(now),
                        onCheckIn: () => _punch(checkOut: false),
                        onCheckOut: () => _punch(checkOut: true),
                      ),
                    ),
                    if (outsideBlocked) ...[
                      const SizedBox(height: 12),
                      OutlinedButton.icon(
                        onPressed: state.refreshLocation,
                        icon: const Icon(Icons.refresh_rounded, size: 18),
                        label: const Text('تحديث الموقع'),
                        style: OutlinedButton.styleFrom(
                          minimumSize: const Size.fromHeight(50),
                          backgroundColor: AppColors.white,
                          foregroundColor: AppColors.ink700,
                          side: const BorderSide(color: AppColors.ink150),
                          shape: RoundedRectangleBorder(
                            borderRadius: BorderRadius.circular(14),
                          ),
                          textStyle: const TextStyle(
                            fontFamily: 'Tajawal',
                            fontSize: 13,
                            fontWeight: FontWeight.w700,
                          ),
                        ),
                      ),
                    ] else ...[
                      const SizedBox(height: 10),
                      const Text(
                        'سيتم التحقق من موقعك على الخادم قبل اعتماد السجل',
                        textAlign: TextAlign.center,
                        style: TextStyle(
                          fontSize: 10.5,
                          color: AppColors.ink400,
                        ),
                      ),
                      const SizedBox(height: 12),
                      _SecurityCard(isMock: isMock),
                    ],
                    if (isMock && outsideBlocked) ...[
                      const SizedBox(height: 12),
                      const _MockLocationNote(),
                    ],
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
                    if (record != null) ...[
                      const SizedBox(height: 16),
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
                    ],
                  ],
                ],
              ),
            ),
          ],
        ),
      ),
    );
  }

  double _workedFraction(
    AttendanceState state,
    DateTime now,
    TodaySchedule? schedule,
  ) {
    final checkIn = state.today?.record?.checkIn;
    if (checkIn == null) return 0;
    final worked = now.difference(checkIn).inMinutes;
    final target = schedule?.dailyMinutes ?? 480;
    if (target <= 0) return 0;
    return (worked / target).clamp(0.0, 1.0);
  }

  double _shiftFraction(DateTime now, TodaySchedule? schedule) {
    if (schedule == null ||
        schedule.startTime.isEmpty ||
        schedule.endTime.isEmpty) {
      return 0.76;
    }
    final startParts = schedule.startTime.split(':');
    final endParts = schedule.endTime.split(':');
    final start = DateTime(
      now.year,
      now.month,
      now.day,
      int.tryParse(startParts[0]) ?? 0,
      int.tryParse(startParts[1]) ?? 0,
    );
    var end = DateTime(
      now.year,
      now.month,
      now.day,
      int.tryParse(endParts[0]) ?? 0,
      int.tryParse(endParts[1]) ?? 0,
    );
    if (end.isBefore(start)) end = end.add(const Duration(days: 1));
    final total = end.difference(start).inMinutes;
    if (total <= 0) return 0.76;
    return (now.difference(start).inMinutes / total).clamp(0.06, 1.0);
  }
}

class _AttendanceHeader extends StatelessWidget {
  const _AttendanceHeader({
    required this.inside,
    required this.hasFix,
    required this.now,
  });

  final bool inside;
  final bool hasFix;
  final DateTime now;

  @override
  Widget build(BuildContext context) {
    return Container(
      width: double.infinity,
      decoration: const BoxDecoration(gradient: AppColors.headerGradient),
      child: SafeArea(
        bottom: false,
        child: Padding(
          padding: const EdgeInsets.fromLTRB(18, 14, 18, 16),
          child: Row(
            children: [
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    const Text(
                      'تسجيل الحضور',
                      style: TextStyle(
                        fontSize: 16,
                        fontWeight: FontWeight.w800,
                        color: Colors.white,
                      ),
                    ),
                    const SizedBox(height: 2),
                    Text(
                      formatWeekday(now),
                      style: const TextStyle(
                        fontSize: 11.5,
                        color: Colors.white60,
                      ),
                    ),
                  ],
                ),
              ),
              MBadge(
                !hasFix
                    ? 'بانتظار الموقع'
                    : (inside ? 'داخل النطاق' : 'خارج النطاق'),
                tone: !hasFix
                    ? BadgeTone.neutral
                    : (inside ? BadgeTone.success : BadgeTone.danger),
              ),
            ],
          ),
        ),
      ),
    );
  }
}

class _MapSection extends StatelessWidget {
  const _MapSection({
    required this.state,
    required this.inside,
    required this.hasFix,
    required this.distance,
    required this.radius,
    required this.height,
  });

  final AttendanceState state;
  final bool inside;
  final bool hasFix;
  final int distance;
  final int radius;
  final double height;

  @override
  Widget build(BuildContext context) {
    final statusColor = !hasFix
        ? AppColors.ink600
        : (inside ? AppColors.success600 : AppColors.danger600);

    return SizedBox(
      height: height,
      child: Stack(
        children: [
          Positioned.fill(
            child: GeofenceMap(
              radiusM: radius,
              distanceM: hasFix ? distance : 0,
              bearingDeg: state.bearingFromLocation,
              accuracyM: state.deviceLocation?.accuracy ?? 0,
              inside: inside,
              hasFix: hasFix,
              height: height,
              borderRadius: const BorderRadius.vertical(
                bottom: Radius.circular(22),
              ),
            ),
          ),
          PositionedDirectional(
            start: 12,
            top: 12,
            child: Container(
              padding: const EdgeInsets.symmetric(horizontal: 11, vertical: 8),
              decoration: BoxDecoration(
                color: Colors.white.withValues(alpha: 0.95),
                borderRadius: BorderRadius.circular(11),
                boxShadow: [
                  BoxShadow(
                    color: AppColors.ink900.withValues(alpha: 0.08),
                    blurRadius: 12,
                    offset: const Offset(0, 4),
                  ),
                ],
              ),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    !hasFix
                        ? 'جارٍ تحديد موقعك'
                        : (inside ? 'أنت داخل النطاق' : 'أنت خارج النطاق'),
                    style: TextStyle(
                      fontSize: 11,
                      fontWeight: FontWeight.w700,
                      color: statusColor,
                    ),
                  ),
                  const SizedBox(height: 1),
                  Text(
                    !hasFix
                        ? 'بانتظار إشارة GPS'
                        : 'المسافة $distance م · النطاق $radius م',
                    style: const TextStyle(
                      fontSize: 10.5,
                      color: AppColors.ink400,
                    ),
                  ),
                ],
              ),
            ),
          ),
          PositionedDirectional(
            end: 12,
            top: 12,
            child: GestureDetector(
              onTap: state.refreshLocation,
              child: Container(
                width: 34,
                height: 34,
                decoration: BoxDecoration(
                  color: Colors.white.withValues(alpha: 0.95),
                  borderRadius: BorderRadius.circular(10),
                  boxShadow: [
                    BoxShadow(
                      color: AppColors.ink900.withValues(alpha: 0.08),
                      blurRadius: 12,
                      offset: const Offset(0, 4),
                    ),
                  ],
                ),
                child: const Icon(
                  Icons.my_location_rounded,
                  size: 17,
                  color: AppColors.ink600,
                ),
              ),
            ),
          ),
        ],
      ),
    );
  }
}

class _LocationCard extends StatelessWidget {
  const _LocationCard({
    required this.location,
    required this.hasFix,
    required this.inside,
    required this.distance,
    required this.accuracy,
    required this.shiftLabel,
    required this.lateMinutes,
  });

  final WorkLocationInfo? location;
  final bool hasFix;
  final bool inside;
  final int distance;
  final double accuracy;
  final String shiftLabel;
  final int lateMinutes;

  @override
  Widget build(BuildContext context) {
    final subtitle = location == null
        ? '—'
        : (location!.subtitle.isNotEmpty
              ? location!.subtitle
              : '${location!.latitude.toStringAsFixed(5)}, ${location!.longitude.toStringAsFixed(5)}');

    return MCard(
      padding: const EdgeInsets.all(13),
      child: Column(
        children: [
          Row(
            children: [
              Container(
                width: 36,
                height: 36,
                decoration: BoxDecoration(
                  color: AppColors.brand100,
                  borderRadius: BorderRadius.circular(11),
                ),
                child: const Icon(
                  Icons.place_rounded,
                  size: 18,
                  color: AppColors.brand600,
                ),
              ),
              const SizedBox(width: 10),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      location?.name ?? '—',
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                      style: const TextStyle(
                        fontSize: 13,
                        fontWeight: FontWeight.w700,
                      ),
                    ),
                    const SizedBox(height: 2),
                    Text(
                      subtitle,
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                      style: const TextStyle(
                        fontSize: 10.5,
                        color: AppColors.ink400,
                      ),
                    ),
                  ],
                ),
              ),
              const SizedBox(width: 8),
              Column(
                crossAxisAlignment: CrossAxisAlignment.end,
                children: [
                  const Text(
                    'المسافة',
                    style: TextStyle(fontSize: 10.5, color: AppColors.ink400),
                  ),
                  const SizedBox(height: 1),
                  Text(
                    hasFix ? '$distance م' : '—',
                    style: TextStyle(
                      fontSize: 15,
                      fontWeight: FontWeight.w800,
                      color: !hasFix
                          ? AppColors.ink400
                          : (inside
                                ? AppColors.success600
                                : AppColors.danger600),
                    ),
                  ),
                ],
              ),
            ],
          ),
          const Divider(height: 22, color: AppColors.ink150),
          Row(
            children: [
              Expanded(
                child: _Metric(
                  label: 'دقة GPS',
                  value: hasFix ? '± ${accuracy.round()} م' : '—',
                ),
              ),
              Expanded(child: _Metric(label: 'الوردية', value: shiftLabel)),
              Expanded(
                child: _Metric(
                  label: 'التأخير',
                  value: lateMinutes > 0 ? '$lateMinutes د' : '0 د',
                  tone: lateMinutes > 0
                      ? AppColors.warning600
                      : AppColors.ink900,
                ),
              ),
            ],
          ),
        ],
      ),
    );
  }
}

class _OutsideAlert extends StatelessWidget {
  const _OutsideAlert({
    required this.location,
    required this.distance,
    required this.remaining,
    required this.radius,
  });

  final WorkLocationInfo? location;
  final int distance;
  final int remaining;
  final int radius;

  @override
  Widget build(BuildContext context) {
    const deep = Color(0xFFA32A34);
    return Container(
      padding: const EdgeInsets.all(14),
      decoration: BoxDecoration(
        color: const Color(0xFFFFF7F8),
        borderRadius: BorderRadius.circular(18),
        border: Border.all(color: const Color(0xFFF6C9CD)),
      ),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Container(
            width: 34,
            height: 34,
            decoration: BoxDecoration(
              color: AppColors.danger100,
              borderRadius: BorderRadius.circular(10),
            ),
            child: const Icon(
              Icons.error_outline_rounded,
              size: 18,
              color: AppColors.danger600,
            ),
          ),
          const SizedBox(width: 9),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                const Text(
                  'لا يمكن تسجيل الحضور من موقعك الحالي',
                  style: TextStyle(
                    fontSize: 12.5,
                    fontWeight: FontWeight.w700,
                    color: deep,
                  ),
                ),
                const SizedBox(height: 2),
                Text(
                  'أنت على بُعد $distance متراً من ${location?.name ?? 'موقع العمل'}. '
                  'اقترب $remaining متراً على الأقل لتصبح داخل النطاق المسموح ($radius م).',
                  style: TextStyle(
                    fontSize: 10.5,
                    color: deep.withValues(alpha: 0.8),
                    height: 1.6,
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

class _OutsideDetails extends StatelessWidget {
  const _OutsideDetails({required this.accuracy, required this.device});

  final double accuracy;
  final DeviceLocation? device;

  @override
  Widget build(BuildContext context) {
    final coords = device == null
        ? '—'
        : '${device!.latitude.toStringAsFixed(4)}, ${device!.longitude.toStringAsFixed(4)}';

    return MCard(
      padding: const EdgeInsets.all(14),
      child: Column(
        children: [
          Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              const Text(
                'دقة GPS',
                style: TextStyle(fontSize: 10.5, color: AppColors.ink400),
              ),
              Text(
                device == null ? '—' : '± ${accuracy.round()} م',
                style: const TextStyle(
                  fontSize: 11.5,
                  fontWeight: FontWeight.w700,
                ),
              ),
            ],
          ),
          const Divider(height: 18, color: AppColors.ink150),
          Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              const Text(
                'الموقع الحالي',
                style: TextStyle(fontSize: 10.5, color: AppColors.ink400),
              ),
              Text(
                coords,
                style: const TextStyle(
                  fontSize: 11.5,
                  fontWeight: FontWeight.w600,
                  color: AppColors.ink700,
                ),
              ),
            ],
          ),
        ],
      ),
    );
  }
}

class _PunchButton extends StatelessWidget {
  const _PunchButton({
    required this.checkedIn,
    required this.checkedOut,
    required this.inside,
    required this.hasFix,
    required this.busy,
    required this.canCheckIn,
    required this.canCheckOut,
    required this.workedFraction,
    required this.shiftFraction,
    required this.timeLabel,
    required this.onCheckIn,
    required this.onCheckOut,
  });

  final bool checkedIn;
  final bool checkedOut;
  final bool inside;
  final bool hasFix;
  final bool busy;
  final bool canCheckIn;
  final bool canCheckOut;
  final double workedFraction;
  final double shiftFraction;
  final String timeLabel;
  final VoidCallback onCheckIn;
  final VoidCallback onCheckOut;

  static const _checkInGradient = LinearGradient(
    begin: Alignment.topLeft,
    end: Alignment.bottomRight,
    colors: [Color(0xFF2AB77F), AppColors.success600],
  );

  static const _checkOutGradient = LinearGradient(
    begin: Alignment.topLeft,
    end: Alignment.bottomRight,
    colors: [AppColors.brand500, AppColors.brand700],
  );

  @override
  Widget build(BuildContext context) {
    late final Color color;
    late final IconData icon;
    late final String label;
    late final double ringValue;
    late final bool enabled;
    late final VoidCallback? onTap;
    late final Gradient? gradient;

    if (checkedOut) {
      color = AppColors.success600;
      icon = Icons.task_alt_rounded;
      label = 'تم الانصراف اليوم';
      ringValue = 1;
      enabled = false;
      onTap = null;
      gradient = null;
    } else if (busy) {
      color = AppColors.brand400;
      icon = Icons.hourglass_top_rounded;
      label = 'جارٍ التسجيل…';
      ringValue = 0.5;
      enabled = false;
      onTap = null;
      gradient = null;
    } else if (checkedIn) {
      if (canCheckOut) {
        color = AppColors.brand600;
        icon = Icons.logout_rounded;
        label = 'تسجيل الانصراف';
        ringValue = workedFraction <= 0 ? 0.06 : workedFraction;
        enabled = true;
        onTap = onCheckOut;
        gradient = _checkOutGradient;
      } else {
        color = AppColors.ink200;
        icon = Icons.lock_rounded;
        label = 'الانصراف يتطلب الموقع';
        ringValue = 1;
        enabled = false;
        onTap = null;
        gradient = null;
      }
    } else if (!hasFix) {
      color = AppColors.ink200;
      icon = Icons.location_searching_rounded;
      label = 'بانتظار الموقع';
      ringValue = 0.35;
      enabled = false;
      onTap = null;
      gradient = null;
    } else if (inside) {
      color = AppColors.success500;
      icon = Icons.fingerprint_rounded;
      label = 'تسجيل الحضور';
      ringValue = shiftFraction;
      enabled = canCheckIn;
      onTap = onCheckIn;
      gradient = _checkInGradient;
    } else {
      color = AppColors.ink200;
      icon = Icons.lock_rounded;
      label = 'غير متاح';
      ringValue = 1;
      enabled = false;
      onTap = null;
      gradient = null;
    }

    return SizedBox(
      width: 150,
      height: 150,
      child: Stack(
        alignment: Alignment.center,
        children: [
          SizedBox(
            width: 148,
            height: 148,
            child: CircularProgressIndicator(
              value: ringValue.clamp(0.0, 1.0),
              strokeWidth: 7,
              strokeCap: StrokeCap.round,
              backgroundColor: AppColors.ink150,
              valueColor: AlwaysStoppedAnimation(color),
            ),
          ),
          SizedBox(
            width: 118,
            height: 118,
            child: Material(
              color: Colors.transparent,
              shape: const CircleBorder(),
              clipBehavior: Clip.antiAlias,
              child: InkWell(
                onTap: enabled ? onTap : null,
                customBorder: const CircleBorder(),
                child: Ink(
                  decoration: BoxDecoration(
                    shape: BoxShape.circle,
                    color: enabled ? null : AppColors.ink150,
                    gradient: enabled ? gradient : null,
                    boxShadow: enabled
                        ? [
                            BoxShadow(
                              color: color.withValues(alpha: 0.45),
                              blurRadius: 26,
                              offset: const Offset(0, 14),
                            ),
                          ]
                        : null,
                  ),
                  child: Column(
                    mainAxisAlignment: MainAxisAlignment.center,
                    children: [
                      Icon(
                        icon,
                        size: 26,
                        color: enabled ? Colors.white : AppColors.ink400,
                      ),
                      const SizedBox(height: 3),
                      Padding(
                        padding: const EdgeInsets.symmetric(horizontal: 8),
                        child: Text(
                          label,
                          textAlign: TextAlign.center,
                          style: TextStyle(
                            fontSize: 12.5,
                            fontWeight: FontWeight.w800,
                            color: enabled ? Colors.white : AppColors.ink400,
                            height: 1.2,
                          ),
                        ),
                      ),
                      const SizedBox(height: 2),
                      Text(
                        timeLabel,
                        style: TextStyle(
                          fontSize: 10.5,
                          color: enabled
                              ? Colors.white.withValues(alpha: 0.85)
                              : AppColors.ink300,
                        ),
                      ),
                    ],
                  ),
                ),
              ),
            ),
          ),
        ],
      ),
    );
  }
}

class _SecurityCard extends StatelessWidget {
  const _SecurityCard({required this.isMock});

  final bool isMock;

  @override
  Widget build(BuildContext context) {
    if (isMock) {
      return const _MockLocationNote();
    }

    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 9),
      decoration: BoxDecoration(
        color: AppColors.brand50,
        borderRadius: BorderRadius.circular(14),
        border: Border.all(color: AppColors.brand200),
      ),
      child: Row(
        children: [
          const Icon(
            Icons.shield_outlined,
            size: 15,
            color: AppColors.brand700,
          ),
          const SizedBox(width: 8),
          const Expanded(
            child: Text(
              'تم التحقق من الجهاز · Mock Location: لا',
              style: TextStyle(fontSize: 11, color: AppColors.brand700),
            ),
          ),
        ],
      ),
    );
  }
}

class _MockLocationNote extends StatelessWidget {
  const _MockLocationNote();

  @override
  Widget build(BuildContext context) {
    return const Row(
      mainAxisAlignment: MainAxisAlignment.center,
      children: [
        Icon(Icons.shield_outlined, size: 14, color: AppColors.danger600),
        SizedBox(width: 6),
        Expanded(
          child: Text(
            'تم رصد Mock Location — سيتم إبلاغ الإدارة',
            textAlign: TextAlign.center,
            style: TextStyle(fontSize: 10.5, color: AppColors.danger600),
          ),
        ),
      ],
    );
  }
}

class _WarningBox extends StatelessWidget {
  const _WarningBox({
    required this.icon,
    required this.color,
    required this.background,
    required this.text,
    this.actionLabel,
    this.onAction,
  });

  final IconData icon;
  final Color color;
  final Color background;
  final String text;
  final String? actionLabel;
  final VoidCallback? onAction;

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.all(10),
      decoration: BoxDecoration(
        color: background,
        borderRadius: BorderRadius.circular(12),
      ),
      child: Row(
        children: [
          Icon(icon, size: 16, color: color),
          const SizedBox(width: 7),
          Expanded(
            child: Text(
              text,
              style: TextStyle(fontSize: 11, color: color, height: 1.5),
            ),
          ),
          if (actionLabel != null)
            TextButton(
              onPressed: onAction,
              child: Text(
                actionLabel!,
                style: const TextStyle(fontSize: 11),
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
            fontSize: 13,
            fontWeight: FontWeight.w800,
            color: tone ?? AppColors.ink900,
          ),
        ),
      ],
    );
  }
}
