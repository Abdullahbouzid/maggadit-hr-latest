import 'package:flutter/material.dart' hide Text;
import 'package:provider/provider.dart';
import '../../core/i18n/tr_text.dart';

import '../../core/theme/app_colors.dart';
import '../../core/utils/format.dart';
import '../../core/widgets/m_card.dart';
import '../../core/widgets/m_header.dart';
import '../../models/hr_models.dart';
import '../../repositories/hr_repository.dart';

class HolidaysScreen extends StatefulWidget {
  const HolidaysScreen({super.key});

  @override
  State<HolidaysScreen> createState() => _HolidaysScreenState();
}

class _HolidaysScreenState extends State<HolidaysScreen> {
  late Future<List<Holiday>> _future;

  @override
  void initState() {
    super.initState();
    _future = context.read<HrRepository>().holidays();
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      body: ListView(
        padding: EdgeInsets.zero,
        children: [
          MHeader(
            title: 'العطلات الرسمية',
            subtitle: 'عطلات ليبيا والعطلات المعتمدة من الإدارة',
            showBack: true,
          ),
          Padding(
            padding: const EdgeInsets.fromLTRB(16, 16, 16, 28),
            child: FutureBuilder<List<Holiday>>(
              future: _future,
              builder: (context, snapshot) {
                if (snapshot.connectionState == ConnectionState.waiting) {
                  return const Padding(
                    padding: EdgeInsets.symmetric(vertical: 60),
                    child: Center(
                      child: CircularProgressIndicator(
                        color: AppColors.brand500,
                      ),
                    ),
                  );
                }
                if (snapshot.hasError) {
                  return MEmpty(
                    icon: Icons.cloud_off_rounded,
                    text: 'تعذّر تحميل العطلات',
                    hint: '${snapshot.error}',
                  );
                }

                final holidays = snapshot.data ?? const <Holiday>[];
                if (holidays.isEmpty) {
                  return const MEmpty(
                    icon: Icons.event_busy_outlined,
                    text: 'لا توجد عطلات مسجّلة',
                  );
                }

                final today = DateTime.now();
                final upcoming = holidays
                    .where(
                      (h) => !h.endDate.isBefore(
                        DateTime(today.year, today.month, today.day),
                      ),
                    )
                    .toList();
                final next = upcoming.isNotEmpty ? upcoming.first : null;

                return Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    if (next != null)
                      Container(
                        width: double.infinity,
                        padding: const EdgeInsets.all(18),
                        decoration: BoxDecoration(
                          gradient: AppColors.headerGradient,
                          borderRadius: BorderRadius.circular(18),
                        ),
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            const Text(
                              'العطلة القادمة',
                              style: TextStyle(
                                fontSize: 11,
                                color: Colors.white54,
                              ),
                            ),
                            const SizedBox(height: 6),
                            Text(
                              next.name,
                              style: const TextStyle(
                                fontSize: 20,
                                fontWeight: FontWeight.w800,
                                color: Colors.white,
                              ),
                            ),
                            const SizedBox(height: 6),
                            Text(
                              '${formatDate(next.startDate)} · ${next.days} ${next.days == 1 ? 'يوم' : 'أيام'}',
                              style: const TextStyle(
                                fontSize: 11.5,
                                color: Colors.white70,
                              ),
                            ),
                            const SizedBox(height: 14),
                            Row(
                              children: [
                                Container(
                                  padding: const EdgeInsets.symmetric(
                                    horizontal: 12,
                                    vertical: 6,
                                  ),
                                  decoration: BoxDecoration(
                                    color: Colors.white.withValues(alpha: 0.14),
                                    borderRadius: BorderRadius.circular(99),
                                  ),
                                  child: Text(
                                    daysUntilLabel(next.startDate),
                                    style: const TextStyle(
                                      fontSize: 12,
                                      fontWeight: FontWeight.w700,
                                      color: Colors.white,
                                    ),
                                  ),
                                ),
                              ],
                            ),
                          ],
                        ),
                      ),
                    const SizedBox(height: 18),
                    const MSectionHeader(title: 'التقويم'),
                    ...holidays.map(
                      (holiday) => Padding(
                        padding: const EdgeInsets.only(bottom: 8),
                        child: MCard(
                          padding: const EdgeInsets.symmetric(
                            horizontal: 14,
                            vertical: 12,
                          ),
                          child: Row(
                            children: [
                              Container(
                                width: 44,
                                height: 44,
                                decoration: BoxDecoration(
                                  color: AppColors.brand100,
                                  borderRadius: BorderRadius.circular(12),
                                ),
                                child: Column(
                                  mainAxisAlignment: MainAxisAlignment.center,
                                  children: [
                                    Text(
                                      '${holiday.startDate.day}',
                                      style: const TextStyle(
                                        fontSize: 15,
                                        fontWeight: FontWeight.w800,
                                        color: AppColors.brand700,
                                        height: 1,
                                      ),
                                    ),
                                    Text(
                                      formatShortDate(holiday.startDate)
                                          .split(' ')
                                          .last,
                                      style: const TextStyle(
                                        fontSize: 9,
                                        color: AppColors.brand600,
                                      ),
                                    ),
                                  ],
                                ),
                              ),
                              const SizedBox(width: 12),
                              Expanded(
                                child: Column(
                                  crossAxisAlignment: CrossAxisAlignment.start,
                                  children: [
                                    Text(
                                      holiday.name,
                                      style: const TextStyle(
                                        fontSize: 13,
                                        fontWeight: FontWeight.w700,
                                      ),
                                    ),
                                    const SizedBox(height: 3),
                                    Text(
                                      '${formatShortDate(holiday.startDate)} — ${formatShortDate(holiday.endDate)}',
                                      style: const TextStyle(
                                        fontSize: 10.5,
                                        color: AppColors.ink400,
                                      ),
                                    ),
                                  ],
                                ),
                              ),
                              Text(
                                '${holiday.days} ${holiday.days == 1 ? 'يوم' : 'أيام'}',
                                style: const TextStyle(
                                  fontSize: 11,
                                  fontWeight: FontWeight.w700,
                                  color: AppColors.brand600,
                                ),
                              ),
                            ],
                          ),
                        ),
                      ),
                    ),
                  ],
                );
              },
            ),
          ),
        ],
      ),
    );
  }
}
