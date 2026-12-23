import 'package:flutter/material.dart' hide Text;
import 'package:provider/provider.dart';
import '../../core/i18n/tr_text.dart';

import '../../core/api/api_exception.dart';
import '../../core/theme/app_colors.dart';
import '../../core/utils/format.dart';
import '../../core/widgets/m_badge.dart';
import '../../core/widgets/m_card.dart';
import '../../core/widgets/m_header.dart';
import '../../state/leave_state.dart';
import 'leave_request_screen.dart';

class LeaveScreen extends StatefulWidget {
  const LeaveScreen({super.key});

  @override
  State<LeaveScreen> createState() => _LeaveScreenState();
}

class _LeaveScreenState extends State<LeaveScreen> {
  int _tab = 0;

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback((_) {
      final state = context.read<LeaveState>();
      if (state.balances.isEmpty && !state.loading) state.load();
    });
  }

  Future<void> _openRequest() async {
    final created = await Navigator.of(
      context,
    ).push<bool>(MaterialPageRoute(builder: (_) => const LeaveRequestScreen()));
    if (created == true && mounted) {
      setState(() => _tab = 1);
    }
  }

  @override
  Widget build(BuildContext context) {
    final state = context.watch<LeaveState>();

    return Scaffold(
      floatingActionButton: FloatingActionButton.extended(
        onPressed: _openRequest,
        backgroundColor: AppColors.brand500,
        foregroundColor: Colors.white,
        icon: const Icon(Icons.add_rounded, size: 20),
        label: const Text(
          'طلب إجازة',
          style: TextStyle(fontFamily: 'Tajawal', fontWeight: FontWeight.w700),
        ),
      ),
      body: ListView(
        padding: EdgeInsets.zero,
        children: [
          MHeader(
            title: 'الإجازات',
            subtitle:
                '${numberLabel(state.balances.fold<double>(0, (sum, b) => sum + b.balanceDays))} يوم متبقٍ · ${state.pendingCount} طلب قيد الانتظار',
            trailing: MIconButton(
              icon: Icons.refresh_rounded,
              onTap: state.load,
            ),
            child: Row(
              children: [
                _TabChip(
                  label: 'رصيدي',
                  active: _tab == 0,
                  onTap: () => setState(() => _tab = 0),
                ),
                const SizedBox(width: 8),
                _TabChip(
                  label: 'طلباتي (${state.requests.length})',
                  active: _tab == 1,
                  onTap: () => setState(() => _tab = 1),
                ),
              ],
            ),
          ),
          Padding(
            padding: const EdgeInsets.fromLTRB(16, 16, 16, 90),
            child: state.loading
                ? const Padding(
                    padding: EdgeInsets.symmetric(vertical: 60),
                    child: Center(
                      child: CircularProgressIndicator(
                        color: AppColors.brand500,
                      ),
                    ),
                  )
                : (_tab == 0
                      ? _BalancesTab(state: state)
                      : _RequestsTab(state: state)),
          ),
        ],
      ),
    );
  }
}

class _TabChip extends StatelessWidget {
  const _TabChip({
    required this.label,
    required this.active,
    required this.onTap,
  });

  final String label;
  final bool active;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    return GestureDetector(
      onTap: onTap,
      child: Container(
        padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 8),
        decoration: BoxDecoration(
          color: active ? Colors.white : Colors.white.withValues(alpha: 0.10),
          borderRadius: BorderRadius.circular(99),
          border: Border.all(
            color: Colors.white.withValues(alpha: active ? 0 : 0.16),
          ),
        ),
        child: Text(
          label,
          style: TextStyle(
            fontSize: 12,
            fontWeight: FontWeight.w700,
            color: active ? AppColors.brand800 : Colors.white70,
          ),
        ),
      ),
    );
  }
}

class _BalancesTab extends StatelessWidget {
  const _BalancesTab({required this.state});

  final LeaveState state;

  @override
  Widget build(BuildContext context) {
    if (state.balances.isEmpty) {
      return const MEmpty(
        icon: Icons.beach_access_outlined,
        text: 'لا توجد أرصدة إجازات بعد',
      );
    }

    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        ...state.balances.map((balance) {
          final remaining = balance.balanceDays;
          final used = balance.usedDays;
          final total = remaining + used;
          final ratio = total <= 0 ? 0.0 : (remaining / total).clamp(0.0, 1.0);

          return Padding(
            padding: const EdgeInsets.only(bottom: 10),
            child: MCard(
              padding: const EdgeInsets.all(14),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Row(
                    children: [
                      Expanded(
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Text(
                              balance.type,
                              style: const TextStyle(
                                fontSize: 13.5,
                                fontWeight: FontWeight.w800,
                              ),
                            ),
                            const SizedBox(height: 2),
                            Text(
                              'الرصيد السنوي ${numberLabel(balance.annualDays)} يوم · المستخدم ${numberLabel(used)}',
                              style: const TextStyle(
                                fontSize: 10.5,
                                color: AppColors.ink400,
                              ),
                            ),
                          ],
                        ),
                      ),
                      Column(
                        crossAxisAlignment: CrossAxisAlignment.end,
                        children: [
                          Text(
                            numberLabel(remaining),
                            style: const TextStyle(
                              fontSize: 20,
                              fontWeight: FontWeight.w800,
                              color: AppColors.brand700,
                            ),
                          ),
                          const Text(
                            'يوم',
                            style: TextStyle(
                              fontSize: 9.5,
                              color: AppColors.ink400,
                            ),
                          ),
                        ],
                      ),
                    ],
                  ),
                  const SizedBox(height: 10),
                  ClipRRect(
                    borderRadius: BorderRadius.circular(99),
                    child: LinearProgressIndicator(
                      value: ratio.toDouble(),
                      minHeight: 6,
                      backgroundColor: AppColors.ink100,
                      valueColor: const AlwaysStoppedAnimation(
                        AppColors.brand400,
                      ),
                    ),
                  ),
                  const SizedBox(height: 8),
                  Row(
                    children: [
                      const Icon(
                        Icons.schedule_rounded,
                        size: 12,
                        color: AppColors.ink400,
                      ),
                      const SizedBox(width: 4),
                      Text(
                        '${numberLabel(balance.balanceHours)} ساعة متاحة',
                        style: const TextStyle(
                          fontSize: 10,
                          color: AppColors.ink400,
                        ),
                      ),
                      const Spacer(),
                      const Text(
                        'يشمل التحويل بين الأيام والساعات',
                        style: TextStyle(
                          fontSize: 9.5,
                          color: AppColors.ink300,
                        ),
                      ),
                    ],
                  ),
                ],
              ),
            ),
          );
        }),
        const SizedBox(height: 8),
        Container(
          padding: const EdgeInsets.all(12),
          decoration: BoxDecoration(
            color: AppColors.brand50,
            borderRadius: BorderRadius.circular(12),
            border: Border.all(color: AppColors.brand100),
          ),
          child: const Row(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Icon(
                Icons.info_outline_rounded,
                size: 16,
                color: AppColors.brand600,
              ),
              SizedBox(width: 8),
              Expanded(
                child: Text(
                  'أي شحن أو خصم للرصيد يُسجَّل في سجل حركات مستقل مع الرصيد قبل وبعد، ولا يمكن تعديل الرصيد مباشرة.',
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
    );
  }
}

class _RequestsTab extends StatelessWidget {
  const _RequestsTab({required this.state});

  final LeaveState state;

  Future<void> _cancel(BuildContext context, int id) async {
    final confirmed = await showDialog<bool>(
      context: context,
      builder: (dialogContext) => AlertDialog(
        title: const Text(
          'إلغاء الطلب',
          style: TextStyle(fontSize: 16, fontWeight: FontWeight.w800),
        ),
        content: const Text(
          'سيُعاد الرصيد إلى حسابك إذا كان الطلب معتمداً. هل تريد المتابعة؟',
          style: TextStyle(fontSize: 13),
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(dialogContext, false),
            child: const Text('تراجع'),
          ),
          FilledButton(
            onPressed: () => Navigator.pop(dialogContext, true),
            child: const Text('إلغاء الطلب'),
          ),
        ],
      ),
    );
    if (confirmed != true) return;

    try {
      await state.cancel(id);
      if (!context.mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(
          content: Text('تم إلغاء الطلب.'),
          backgroundColor: AppColors.success600,
        ),
      );
    } on ApiException catch (e) {
      if (!context.mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(e.message),
          backgroundColor: AppColors.danger600,
        ),
      );
    }
  }

  @override
  Widget build(BuildContext context) {
    if (state.requests.isEmpty) {
      return const MEmpty(
        icon: Icons.event_note_outlined,
        text: 'لا توجد طلبات إجازة',
        hint: 'اضغط «طلب إجازة» لتقديم طلب جديد',
      );
    }

    return Column(
      children: [
        ...state.requests.map(
          (request) => Padding(
            padding: const EdgeInsets.only(bottom: 10),
            child: MCard(
              padding: const EdgeInsets.all(14),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Row(
                    children: [
                      Expanded(
                        child: Text(
                          request.type,
                          style: const TextStyle(
                            fontSize: 13.5,
                            fontWeight: FontWeight.w800,
                          ),
                        ),
                      ),
                      MBadge(
                        request.statusLabel,
                        tone: leaveTone(request.status),
                      ),
                    ],
                  ),
                  const SizedBox(height: 8),
                  Row(
                    children: [
                      const Icon(
                        Icons.date_range_rounded,
                        size: 14,
                        color: AppColors.ink400,
                      ),
                      const SizedBox(width: 5),
                      Text(
                        '${formatShortDate(request.startDate)} — ${formatShortDate(request.endDate)}',
                        style: const TextStyle(
                          fontSize: 11.5,
                          color: AppColors.ink600,
                        ),
                      ),
                      const Spacer(),
                      Text(
                        request.durationLabel,
                        style: const TextStyle(
                          fontSize: 11.5,
                          fontWeight: FontWeight.w700,
                          color: AppColors.brand700,
                        ),
                      ),
                    ],
                  ),
                  if (request.reason != null && request.reason!.isNotEmpty) ...[
                    const SizedBox(height: 6),
                    Text(
                      request.reason!,
                      maxLines: 2,
                      overflow: TextOverflow.ellipsis,
                      style: const TextStyle(
                        fontSize: 11,
                        color: AppColors.ink500,
                      ),
                    ),
                  ],
                  if (request.decisionNotes != null &&
                      request.decisionNotes!.isNotEmpty) ...[
                    const SizedBox(height: 6),
                    Container(
                      padding: const EdgeInsets.all(8),
                      decoration: BoxDecoration(
                        color: request.status == 'rejected'
                            ? AppColors.danger100
                            : AppColors.success100,
                        borderRadius: BorderRadius.circular(8),
                      ),
                      child: Text(
                        request.decisionNotes!,
                        style: TextStyle(
                          fontSize: 10.5,
                          color: request.status == 'rejected'
                              ? AppColors.danger600
                              : AppColors.success600,
                        ),
                      ),
                    ),
                  ],
                  const Divider(height: 18),
                  Row(
                    children: [
                      const Icon(
                        Icons.route_rounded,
                        size: 13,
                        color: AppColors.ink400,
                      ),
                      const SizedBox(width: 5),
                      const Expanded(
                        child: Text(
                          'المدير المباشر ← الموارد البشرية',
                          style: TextStyle(
                            fontSize: 10,
                            color: AppColors.ink400,
                          ),
                        ),
                      ),
                      if (request.canCancel)
                        TextButton(
                          onPressed: () => _cancel(context, request.id),
                          style: TextButton.styleFrom(
                            padding: EdgeInsets.zero,
                            minimumSize: const Size(0, 0),
                            tapTargetSize: MaterialTapTargetSize.shrinkWrap,
                          ),
                          child: const Text(
                            'إلغاء الطلب',
                            style: TextStyle(
                              fontSize: 11,
                              color: AppColors.danger600,
                              fontWeight: FontWeight.w700,
                            ),
                          ),
                        ),
                    ],
                  ),
                ],
              ),
            ),
          ),
        ),
      ],
    );
  }
}
