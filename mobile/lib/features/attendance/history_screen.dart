import 'package:flutter/material.dart' hide Text;
import 'package:provider/provider.dart';
import '../../core/i18n/tr_text.dart';

import '../../core/theme/app_colors.dart';
import '../../core/utils/format.dart';
import '../../core/widgets/m_badge.dart';
import '../../core/widgets/m_card.dart';
import '../../core/widgets/m_header.dart';
import '../../models/hr_models.dart';
import '../../state/attendance_state.dart';

class HistoryScreen extends StatefulWidget {
  const HistoryScreen({super.key, this.showBack = true});

  final bool showBack;

  @override
  State<HistoryScreen> createState() => _HistoryScreenState();
}

class _HistoryScreenState extends State<HistoryScreen> {
  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback((_) {
      final state = context.read<AttendanceState>();
      if (state.history.isEmpty) state.load();
    });
  }

  @override
  Widget build(BuildContext context) {
    final state = context.watch<AttendanceState>();
    final records = state.history;
    final totalWorked = records.fold<int>(
      0,
      (sum, record) => sum + record.workedMinutes,
    );
    final totalLate = records.fold<int>(
      0,
      (sum, record) => sum + record.lateMinutes,
    );
    final totalOvertime = records.fold<int>(
      0,
      (sum, record) => sum + record.overtimeMinutes,
    );

    return Scaffold(
      body: ListView(
        padding: EdgeInsets.zero,
        children: [
          MHeader(
            title: 'سجل الحضور والانصراف',
            subtitle: formatMonthYear(DateTime.now()),
            showBack: widget.showBack,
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
                Row(
                  children: [
                    Expanded(
                      child: _SummaryCard(
                        label: 'أيام العمل',
                        value:
                            '${records.where((r) => r.checkIn != null).length}',
                        unit: 'يوم',
                      ),
                    ),
                    const SizedBox(width: 8),
                    Expanded(
                      child: _SummaryCard(
                        label: 'إجمالي الساعات',
                        value: numberLabel(totalWorked / 60),
                        unit: 'ساعة',
                      ),
                    ),
                  ],
                ),
                const SizedBox(height: 8),
                Row(
                  children: [
                    Expanded(
                      child: _SummaryCard(
                        label: 'التأخير',
                        value: minutesLabel(totalLate),
                        unit: '',
                      ),
                    ),
                    const SizedBox(width: 8),
                    Expanded(
                      child: _SummaryCard(
                        label: 'الإضافي',
                        value: minutesLabel(totalOvertime),
                        unit: '',
                      ),
                    ),
                  ],
                ),
                const SizedBox(height: 18),
                const MSectionHeader(title: 'السجل اليومي'),
                if (state.loading)
                  const Padding(
                    padding: EdgeInsets.symmetric(vertical: 40),
                    child: Center(
                      child: CircularProgressIndicator(
                        color: AppColors.brand500,
                      ),
                    ),
                  )
                else if (records.isEmpty)
                  const MEmpty(
                    icon: Icons.history_toggle_off_rounded,
                    text: 'لا توجد سجلات لهذا الشهر',
                  )
                else
                  ...records.map(
                    (record) => Padding(
                      padding: const EdgeInsets.only(bottom: 8),
                      child: _RecordTile(record: record),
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

class _RecordTile extends StatelessWidget {
  const _RecordTile({required this.record});

  final AttendanceRecord record;

  @override
  Widget build(BuildContext context) {
    return MCard(
      padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 12),
      child: Column(
        children: [
          Row(
            children: [
              Column(
                children: [
                  Text(
                    '${record.workDate.day}',
                    style: const TextStyle(
                      fontSize: 17,
                      fontWeight: FontWeight.w800,
                      height: 1.1,
                    ),
                  ),
                  Text(
                    formatShortDate(record.workDate).split(' ').last,
                    style: const TextStyle(
                      fontSize: 10,
                      color: AppColors.ink400,
                    ),
                  ),
                ],
              ),
              const SizedBox(width: 12),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Row(
                      children: [
                        const Icon(
                          Icons.login_rounded,
                          size: 13,
                          color: AppColors.success500,
                        ),
                        const SizedBox(width: 4),
                        Text(
                          formatTime(record.checkIn),
                          style: const TextStyle(
                            fontSize: 12,
                            fontWeight: FontWeight.w700,
                          ),
                        ),
                        const SizedBox(width: 12),
                        const Icon(
                          Icons.logout_rounded,
                          size: 13,
                          color: AppColors.info500,
                        ),
                        const SizedBox(width: 4),
                        Text(
                          formatTime(record.checkOut),
                          style: const TextStyle(
                            fontSize: 12,
                            fontWeight: FontWeight.w700,
                          ),
                        ),
                      ],
                    ),
                    const SizedBox(height: 4),
                    Text(
                      'عمل ${minutesLabel(record.workedMinutes)}'
                      '${record.lateMinutes > 0 ? ' · تأخير ${record.lateMinutes} د' : ''}'
                      '${record.overtimeMinutes > 0 ? ' · إضافي ${record.overtimeMinutes} د' : ''}',
                      style: const TextStyle(
                        fontSize: 10.5,
                        color: AppColors.ink400,
                      ),
                    ),
                  ],
                ),
              ),
              MBadge(record.statusLabel, tone: attendanceTone(record.status)),
            ],
          ),
          if (record.notes != null && record.notes!.isNotEmpty) ...[
            const Divider(height: 16),
            Row(
              children: [
                const Icon(
                  Icons.sticky_note_2_outlined,
                  size: 13,
                  color: AppColors.ink400,
                ),
                const SizedBox(width: 5),
                Expanded(
                  child: Text(
                    record.notes!,
                    style: const TextStyle(
                      fontSize: 10.5,
                      color: AppColors.ink500,
                    ),
                  ),
                ),
              ],
            ),
          ],
        ],
      ),
    );
  }
}

class _SummaryCard extends StatelessWidget {
  const _SummaryCard({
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
      padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 11),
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
                    fontSize: 16,
                    fontWeight: FontWeight.w800,
                    color: AppColors.ink900,
                  ),
                ),
                if (unit.isNotEmpty)
                  TextSpan(
                    text: ' $unit',
                    style: const TextStyle(
                      fontSize: 10,
                      color: AppColors.ink400,
                      fontWeight: FontWeight.w600,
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
