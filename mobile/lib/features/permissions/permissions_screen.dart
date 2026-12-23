import 'package:flutter/material.dart' hide Text;
import 'package:provider/provider.dart';

import '../../core/i18n/tr_text.dart';

import '../../core/api/api_exception.dart';
import '../../core/theme/app_colors.dart';
import '../../core/utils/format.dart';
import '../../core/widgets/m_badge.dart';
import '../../core/widgets/m_card.dart';
import '../../core/widgets/m_header.dart';
import '../../models/hr_models.dart';
import '../../state/permission_state.dart';
import 'permission_request_screen.dart';

class PermissionsScreen extends StatefulWidget {
  const PermissionsScreen({super.key});

  @override
  State<PermissionsScreen> createState() => _PermissionsScreenState();
}

class _PermissionsScreenState extends State<PermissionsScreen> {
  int _tab = 0;

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback((_) {
      final state = context.read<PermissionState>();
      if (state.items.isEmpty && !state.loading) state.load();
    });
  }

  Future<void> _openRequest() async {
    final created = await Navigator.of(context).push<bool>(
      MaterialPageRoute(builder: (_) => const PermissionRequestScreen()),
    );
    if (created == true && mounted) setState(() => _tab = 0);
  }

  Future<void> _cancel(AttendancePermissionItem item) async {
    final state = context.read<PermissionState>();
    try {
      await state.cancel(item.id);
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(
          content: Text('تم إلغاء الإذن.'),
          backgroundColor: AppColors.success600,
        ),
      );
    } on ApiException catch (e) {
      if (!mounted) return;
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
    final state = context.watch<PermissionState>();
    final items = _tab == 0
        ? state.items
        : state.items.where((item) => item.isPending).toList();

    return Scaffold(
      floatingActionButton: FloatingActionButton.extended(
        onPressed: _openRequest,
        backgroundColor: AppColors.brand500,
        foregroundColor: Colors.white,
        icon: const Icon(Icons.add_rounded, size: 20),
        label: const Text(
          'طلب إذن',
          style: TextStyle(fontFamily: 'Tajawal', fontWeight: FontWeight.w700),
        ),
      ),
      body: ListView(
        padding: EdgeInsets.zero,
        children: [
          MHeader(
            title: 'الأذونات',
            subtitle:
                '${state.pendingCount} قيد الانتظار · ${_minutes(state.approvedMinutes)} معتمدة',
            trailing: MIconButton(
              icon: Icons.refresh_rounded,
              onTap: state.load,
            ),
            child: Row(
              children: [
                _TabChip(
                  label: 'الكل (${state.items.length})',
                  active: _tab == 0,
                  onTap: () => setState(() => _tab = 0),
                ),
                const SizedBox(width: 8),
                _TabChip(
                  label: 'قيد الانتظار (${state.pendingCount})',
                  active: _tab == 1,
                  onTap: () => setState(() => _tab = 1),
                ),
              ],
            ),
          ),
          Padding(
            padding: const EdgeInsets.fromLTRB(16, 16, 16, 96),
            child: state.loading && state.items.isEmpty
                ? const Padding(
                    padding: EdgeInsets.symmetric(vertical: 60),
                    child: Center(
                      child: CircularProgressIndicator(
                        color: AppColors.brand500,
                      ),
                    ),
                  )
                : Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      if (state.error != null)
                        Padding(
                          padding: const EdgeInsets.only(bottom: 12),
                          child: MCard(
                            color: AppColors.danger100,
                            borderColor: AppColors.danger100,
                            child: Text(
                              state.error!,
                              style: const TextStyle(
                                fontSize: 12,
                                color: AppColors.danger600,
                              ),
                            ),
                          ),
                        ),
                      MCard(
                        color: AppColors.brand50,
                        borderColor: AppColors.brand100,
                        child: const Row(
                          children: [
                            Icon(
                              Icons.info_outline_rounded,
                              size: 17,
                              color: AppColors.brand600,
                            ),
                            SizedBox(width: 8),
                            Expanded(
                              child: Text(
                                'الإذن المعتمد يُحتسب ضمن ساعات العمل ويُرفع عنك التأخير أو الخروج المبكر المغطى بمدته.',
                                style: TextStyle(
                                  fontSize: 10.8,
                                  height: 1.55,
                                  color: AppColors.brand700,
                                ),
                              ),
                            ),
                          ],
                        ),
                      ),
                      const SizedBox(height: 14),
                      if (items.isEmpty)
                        MCard(
                          child: SizedBox(
                            width: double.infinity,
                            child: Column(
                              children: [
                                const Icon(
                                  Icons.badge_outlined,
                                  size: 30,
                                  color: AppColors.ink300,
                                ),
                                const SizedBox(height: 8),
                                Text(
                                  _tab == 0
                                      ? 'لا توجد أذونات بعد. اطلب إذناً للتأخير أو الخروج المبكر.'
                                      : 'لا توجد أذونات قيد الانتظار.',
                                  textAlign: TextAlign.center,
                                  style: const TextStyle(
                                    fontSize: 12,
                                    color: AppColors.ink500,
                                  ),
                                ),
                              ],
                            ),
                          ),
                        )
                      else
                        ...items.map(
                          (item) => Padding(
                            padding: const EdgeInsets.only(bottom: 10),
                            child: _PermissionCard(
                              item: item,
                              onCancel: item.canCancel
                                  ? () => _cancel(item)
                                  : null,
                            ),
                          ),
                        ),
                    ],
                  ),
          ),
        ],
      ),
    );
  }

  String _minutes(int minutes) {
    if (minutes < 60) return '$minutes دقيقة';
    final hours = minutes / 60;
    return '${numberLabel(hours)} ساعة';
  }
}

class _PermissionCard extends StatelessWidget {
  const _PermissionCard({required this.item, this.onCancel});

  final AttendancePermissionItem item;
  final VoidCallback? onCancel;

  @override
  Widget build(BuildContext context) {
    final tone = switch (item.status) {
      'approved' => BadgeTone.success,
      'rejected' => BadgeTone.danger,
      'cancelled' => BadgeTone.neutral,
      _ => BadgeTone.warning,
    };

    return MCard(
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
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
                  Icons.badge_outlined,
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
                      item.type,
                      style: const TextStyle(
                        fontSize: 13,
                        fontWeight: FontWeight.w800,
                        color: AppColors.ink800,
                      ),
                    ),
                    const SizedBox(height: 2),
                    Text(
                      '${formatDate(item.workDate)} · ${item.window}',
                      style: const TextStyle(
                        fontSize: 10.8,
                        color: AppColors.ink500,
                      ),
                    ),
                  ],
                ),
              ),
              MBadge(item.statusLabel, tone: tone),
            ],
          ),
          const SizedBox(height: 10),
          Row(
            children: [
              const Icon(
                Icons.timer_outlined,
                size: 14,
                color: AppColors.ink400,
              ),
              const SizedBox(width: 5),
              Text(
                '${item.minutes} دقيقة',
                style: const TextStyle(
                  fontSize: 11.5,
                  fontWeight: FontWeight.w700,
                  color: AppColors.ink700,
                ),
              ),
              if (onCancel != null) ...[
                const Spacer(),
                TextButton(
                  onPressed: onCancel,
                  style: TextButton.styleFrom(
                    foregroundColor: AppColors.danger600,
                    padding: const EdgeInsets.symmetric(horizontal: 8),
                    minimumSize: const Size(0, 30),
                    tapTargetSize: MaterialTapTargetSize.shrinkWrap,
                  ),
                  child: const Text(
                    'إلغاء',
                    style: TextStyle(fontSize: 11, fontWeight: FontWeight.w700),
                  ),
                ),
              ],
            ],
          ),
          if (item.reason != null && item.reason!.isNotEmpty) ...[
            const SizedBox(height: 6),
            Text(
              item.reason!,
              style: const TextStyle(
                fontSize: 11,
                color: AppColors.ink500,
                height: 1.5,
              ),
            ),
          ],
          if (item.decisionNote != null && item.decisionNote!.isNotEmpty) ...[
            const SizedBox(height: 8),
            Container(
              padding: const EdgeInsets.all(9),
              decoration: BoxDecoration(
                color: AppColors.ink50,
                borderRadius: BorderRadius.circular(9),
              ),
              child: Text(
                'ملاحظة الإدارة: ${item.decisionNote}',
                style: const TextStyle(fontSize: 10.5, color: AppColors.ink600),
              ),
            ),
          ],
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
        padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 7),
        decoration: BoxDecoration(
          color: active ? Colors.white : Colors.white24,
          borderRadius: BorderRadius.circular(99),
        ),
        child: Text(
          label,
          style: TextStyle(
            fontSize: 11,
            fontWeight: FontWeight.w700,
            color: active ? AppColors.brand700 : Colors.white,
          ),
        ),
      ),
    );
  }
}
