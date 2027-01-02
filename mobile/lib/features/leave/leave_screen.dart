import 'package:flutter/material.dart' hide Text;
import 'package:provider/provider.dart';

import '../../core/api/api_exception.dart';
import '../../core/i18n/app_l10n.dart';
import '../../core/i18n/tr_text.dart';
import '../../core/theme/app_colors.dart';
import '../../core/utils/format.dart';
import '../../core/widgets/m_badge.dart';
import '../../core/widgets/m_card.dart';
import '../../core/widgets/m_header.dart';
import '../../models/hr_models.dart';
import '../../state/leave_state.dart';
import 'leave_request_screen.dart';

class LeaveScreen extends StatefulWidget {
  const LeaveScreen({super.key});

  @override
  State<LeaveScreen> createState() => _LeaveScreenState();
}

class _LeaveScreenState extends State<LeaveScreen> {
  int _tab = 0;
  String _filter = 'all';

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
      setState(() {
        _tab = 1;
        _filter = 'all';
      });
    }
  }

  @override
  Widget build(BuildContext context) {
    final state = context.watch<LeaveState>();
    final onRequests = _tab == 1;
    final remainingDays = state.balances.fold<double>(
      0,
      (sum, b) => sum + b.balanceDays,
    );

    return Scaffold(
      backgroundColor: AppColors.bg,
      floatingActionButton: onRequests
          ? null
          : FloatingActionButton.extended(
              onPressed: _openRequest,
              backgroundColor: AppColors.brand500,
              foregroundColor: Colors.white,
              icon: const Icon(Icons.add_rounded, size: 20),
              label: const Text(
                'طلب إجازة',
                style: TextStyle(
                  fontFamily: 'Tajawal',
                  fontWeight: FontWeight.w700,
                ),
              ),
            ),
      body: ListView(
        padding: EdgeInsets.zero,
        children: [
          MHeader(
            title: onRequests ? 'طلبات الإجازات' : 'الإجازات',
            subtitle: onRequests
                ? '${state.requests.length} طلبات هذا العام'
                : '${numberLabel(remainingDays)} يوم متبقٍ · ${state.pendingCount} طلب قيد الانتظار',
            trailing: MIconButton(
              icon: Icons.refresh_rounded,
              onTap: state.load,
            ),
            child: onRequests
                ? _FilterChips(
                    current: _filter,
                    counts: {
                      'all': state.requests.length,
                      'pending': state.requests
                          .where((r) => r.isPending)
                          .length,
                      'approved': state.requests
                          .where((r) => r.isApproved)
                          .length,
                      'rejected': state.requests
                          .where((r) => r.isRejected)
                          .length,
                    },
                    onSelect: (value) => setState(() => _filter = value),
                  )
                : Row(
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
            padding: const EdgeInsets.fromLTRB(16, 14, 16, 90),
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
                      : _RequestsTab(
                          state: state,
                          filter: _filter,
                          onCreate: _openRequest,
                        )),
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

class _FilterChips extends StatelessWidget {
  const _FilterChips({
    required this.current,
    required this.counts,
    required this.onSelect,
  });

  final String current;
  final Map<String, int> counts;
  final ValueChanged<String> onSelect;

  @override
  Widget build(BuildContext context) {
    final items = <(String, String)>[
      ('all', 'الكل'),
      ('pending', 'قيد الانتظار · ${counts['pending'] ?? 0}'),
      ('approved', 'معتمد'),
      ('rejected', 'مرفوض'),
    ];

    return SingleChildScrollView(
      scrollDirection: Axis.horizontal,
      clipBehavior: Clip.none,
      child: Row(
        children: [
          for (final (value, label) in items) ...[
            GestureDetector(
              onTap: () => onSelect(value),
              child: Container(
                padding: const EdgeInsets.symmetric(
                  horizontal: 12,
                  vertical: 7,
                ),
                margin: const EdgeInsets.only(left: 6),
                decoration: BoxDecoration(
                  color: current == value
                      ? Colors.white
                      : Colors.white.withValues(alpha: 0.10),
                  borderRadius: BorderRadius.circular(99),
                  border: Border.all(
                    color: current == value
                        ? Colors.white
                        : Colors.white.withValues(alpha: 0.16),
                  ),
                ),
                child: Text(
                  label,
                  style: TextStyle(
                    fontSize: 11.5,
                    fontWeight: FontWeight.w700,
                    color: current == value
                        ? AppColors.brand700
                        : Colors.white,
                  ),
                ),
              ),
            ),
          ],
        ],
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
  const _RequestsTab({
    required this.state,
    required this.filter,
    required this.onCreate,
  });

  final LeaveState state;
  final String filter;
  final VoidCallback onCreate;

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
    final requests = state.requests.where((request) {
      return switch (filter) {
        'pending' => request.isPending,
        'approved' => request.isApproved,
        'rejected' => request.isRejected,
        _ => true,
      };
    }).toList();

    if (requests.isEmpty) {
      return Column(
        children: [
          MEmpty(
            icon: Icons.event_note_outlined,
            text: state.requests.isEmpty
                ? 'لا توجد طلبات إجازة'
                : 'لا توجد طلبات في هذا التصنيف',
            hint: state.requests.isEmpty
                ? 'اضغط «طلب إجازة» لتقديم طلب جديد'
                : null,
          ),
          const SizedBox(height: 12),
          _NewRequestButton(onTap: onCreate),
        ],
      );
    }

    return Column(
      children: [
        ...requests.map(
          (request) => Padding(
            padding: const EdgeInsets.only(bottom: 10),
            child: _RequestCard(
              request: request,
              onCancel: () => _cancel(context, request.id),
            ),
          ),
        ),
        const SizedBox(height: 4),
        _NewRequestButton(onTap: onCreate),
      ],
    );
  }
}

class _NewRequestButton extends StatelessWidget {
  const _NewRequestButton({required this.onTap});

  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    return OutlinedButton.icon(
      onPressed: onTap,
      icon: const Icon(Icons.add_rounded, size: 18),
      label: const Text('طلب إجازة جديد'),
      style: OutlinedButton.styleFrom(
        minimumSize: const Size.fromHeight(48),
        backgroundColor: AppColors.white,
        foregroundColor: AppColors.brand700,
        side: const BorderSide(color: AppColors.ink150),
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(14)),
        textStyle: const TextStyle(
          fontFamily: 'Tajawal',
          fontSize: 13,
          fontWeight: FontWeight.w700,
        ),
      ),
    );
  }
}

class _RequestCard extends StatelessWidget {
  const _RequestCard({required this.request, required this.onCancel});

  final LeaveRequestItem request;
  final VoidCallback onCancel;

  @override
  Widget build(BuildContext context) {
    final (bg, fg, icon) = switch (request.status) {
      'approved' => (
        AppColors.success100,
        AppColors.success600,
        Icons.check_rounded,
      ),
      'rejected' => (
        AppColors.danger100,
        AppColors.danger600,
        Icons.close_rounded,
      ),
      'cancelled' => (
        AppColors.ink100,
        AppColors.ink500,
        Icons.block_rounded,
      ),
      _ => (
        AppColors.brand100,
        AppColors.brand600,
        Icons.wb_sunny_outlined,
      ),
    };

    return MCard(
      padding: const EdgeInsets.all(14),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Container(
                width: 36,
                height: 36,
                decoration: BoxDecoration(
                  color: bg,
                  borderRadius: BorderRadius.circular(11),
                ),
                child: Icon(icon, size: 17, color: fg),
              ),
              const SizedBox(width: 9),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      request.type,
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                      style: const TextStyle(
                        fontSize: 12.5,
                        fontWeight: FontWeight.w700,
                      ),
                    ),
                    const SizedBox(height: 2),
                    Text(
                      '${formatDayRange(request.startDate, request.endDate)} · ${request.durationLabel}',
                      style: const TextStyle(
                        fontSize: 10.5,
                        color: AppColors.ink400,
                      ),
                    ),
                  ],
                ),
              ),
              const SizedBox(width: 6),
              MBadge(request.statusLabel, tone: leaveTone(request.status)),
            ],
          ),
          const Divider(height: 20, color: AppColors.ink150),
          if (request.isPending)
            _ApprovalTracker(request: request)
          else if (request.isApproved)
            Text(
              'تم الخصم من الرصيد · اعتماد ${request.decidedByName ?? 'الموارد البشرية'}',
              style: const TextStyle(
                fontSize: 10.5,
                color: AppColors.ink500,
              ),
            )
          else if (request.isRejected)
            Text(
              'سبب الرفض: ${request.decisionNotes?.isNotEmpty == true ? request.decisionNotes : 'غير محدد'}',
              style: const TextStyle(
                fontSize: 10.5,
                color: AppColors.danger600,
              ),
            )
          else if (request.isCancelled)
            const Text(
              'تم إلغاء الطلب',
              style: TextStyle(fontSize: 10.5, color: AppColors.ink400),
            ),
          if (request.reason != null &&
              request.reason!.isNotEmpty &&
              !request.isRejected) ...[
            const SizedBox(height: 6),
            Text(
              request.reason!,
              maxLines: 2,
              overflow: TextOverflow.ellipsis,
              style: const TextStyle(fontSize: 10.5, color: AppColors.ink400),
            ),
          ],
          if (request.canCancel) ...[
            const SizedBox(height: 6),
            Row(
              children: [
                if (request.hasAttachment) ...[
                  const Icon(
                    Icons.attach_file_rounded,
                    size: 13,
                    color: AppColors.ink400,
                  ),
                  const SizedBox(width: 3),
                ],
                const Spacer(),
                TextButton(
                  onPressed: onCancel,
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
        ],
      ),
    );
  }
}

/// Sent ✓ → Manager → HR chain, mirroring the mockup.
class _ApprovalTracker extends StatelessWidget {
  const _ApprovalTracker({required this.request});

  final LeaveRequestItem request;

  LeaveApprovalStep? _step(int level) {
    for (final step in request.approvals) {
      if (step.level == level) return step;
    }
    return null;
  }

  @override
  Widget build(BuildContext context) {
    final manager = _step(1);
    final hr = _step(2);

    final approved = request.isApproved;
    final rejected = request.isRejected;
    final pending = request.isPending;

    final managerDone = (manager?.isApproved ?? false) || approved;
    final managerRejected = manager?.isRejected ?? false;
    final hrDone = (hr?.isApproved ?? false) || approved;
    final hrRejected = hr?.isRejected ?? false;

    final managerState = managerRejected
        ? _TrackerState.rejected
        : managerDone
        ? _TrackerState.done
        : (rejected ? _TrackerState.rejected : _TrackerState.current);

    final hrState = hrRejected
        ? _TrackerState.rejected
        : hrDone
        ? _TrackerState.done
        : (pending && (managerDone || manager == null))
        ? _TrackerState.current
        : _TrackerState.pending;

    return Row(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        _TrackerStep(
          label: context.tr('أُرسل'),
          state: _TrackerState.done,
        ),
        Expanded(
          child: _TrackerLine(
            color: (managerDone || managerRejected)
                ? AppColors.brand300
                : AppColors.ink150,
          ),
        ),
        _TrackerStep(label: context.tr('المدير'), state: managerState),
        Expanded(
          child: _TrackerLine(
            color: hrDone ? AppColors.brand300 : AppColors.ink150,
          ),
        ),
        _TrackerStep(
          label: context.tr('الموارد البشرية'),
          state: hrState,
        ),
      ],
    );
  }
}

enum _TrackerState { done, current, pending, rejected }

class _TrackerStep extends StatelessWidget {
  const _TrackerStep({required this.label, required this.state});

  final String label;
  final _TrackerState state;

  @override
  Widget build(BuildContext context) {
    final Widget dot;
    late final Color labelColor;
    late final FontWeight labelWeight;

    switch (state) {
      case _TrackerState.done:
        dot = Container(
          width: 16,
          height: 16,
          decoration: const BoxDecoration(
            color: AppColors.success500,
            shape: BoxShape.circle,
          ),
          child: const Icon(Icons.check_rounded, size: 10, color: Colors.white),
        );
        labelColor = AppColors.ink500;
        labelWeight = FontWeight.w600;
      case _TrackerState.current:
        dot = Container(
          width: 22,
          height: 22,
          decoration: BoxDecoration(
            shape: BoxShape.circle,
            color: AppColors.warning500,
            border: Border.all(color: AppColors.warning100, width: 3),
          ),
        );
        labelColor = AppColors.warning600;
        labelWeight = FontWeight.w700;
      case _TrackerState.rejected:
        dot = Container(
          width: 16,
          height: 16,
          decoration: const BoxDecoration(
            color: AppColors.danger500,
            shape: BoxShape.circle,
          ),
          child: const Icon(Icons.close_rounded, size: 10, color: Colors.white),
        );
        labelColor = AppColors.danger600;
        labelWeight = FontWeight.w700;
      case _TrackerState.pending:
        dot = Container(
          width: 16,
          height: 16,
          decoration: const BoxDecoration(
            color: AppColors.ink150,
            shape: BoxShape.circle,
          ),
        );
        labelColor = AppColors.ink400;
        labelWeight = FontWeight.w500;
    }

    return Column(
      children: [
        dot,
        const SizedBox(height: 4),
        Text(
          label,
          textAlign: TextAlign.center,
          style: TextStyle(
            fontSize: 9,
            color: labelColor,
            fontWeight: labelWeight,
          ),
        ),
      ],
    );
  }
}

class _TrackerLine extends StatelessWidget {
  const _TrackerLine({required this.color});

  final Color color;

  @override
  Widget build(BuildContext context) {
    return Container(
      height: 2,
      margin: const EdgeInsets.only(top: 8, left: 4, right: 4),
      color: color,
    );
  }
}
