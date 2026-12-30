import 'package:flutter/material.dart' hide Text;
import 'package:provider/provider.dart';

import '../../core/api/api_exception.dart';
import '../../core/i18n/app_l10n.dart';
import '../../core/i18n/tr_text.dart';
import '../../core/theme/app_colors.dart';
import '../../core/utils/format.dart';
import '../../core/widgets/m_card.dart';
import '../../models/hr_models.dart';
import '../../state/attendance_state.dart';

/// Warns the employee that a previous working day has a check-in without a
/// check-out, and shows the status of the report they already submitted.
class MissedCheckoutCard extends StatelessWidget {
  const MissedCheckoutCard({super.key, required this.info, required this.onClaim});

  final MissedCheckoutInfo info;
  final VoidCallback onClaim;

  @override
  Widget build(BuildContext context) {
    final request = info.request;
    final pending = request?.isPending ?? false;
    final rejected = request?.isRejected ?? false;
    final tone = pending ? AppColors.info100 : AppColors.warning100;
    final toneBorder = pending ? AppColors.info500 : AppColors.warning500;
    final iconColor = pending ? AppColors.info600 : AppColors.warning600;

    return MCard(
      color: tone,
      borderColor: toneBorder.withValues(alpha: 0.35),
      padding: const EdgeInsets.all(13),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Icon(
                pending ? Icons.hourglass_top_rounded : Icons.warning_amber_rounded,
                size: 19,
                color: iconColor,
              ),
              const SizedBox(width: 8),
              Expanded(
                child: Text(
                  pending
                      ? 'طلب تسجيل الانصراف قيد المراجعة'
                      : 'لم تسجّل الانصراف',
                  style: TextStyle(
                    fontSize: 12.5,
                    fontWeight: FontWeight.w800,
                    color: iconColor,
                  ),
                ),
              ),
            ],
          ),
          const SizedBox(height: 4),
          Text(
            'يوم ${formatDate(info.workDate)}'
            '${info.checkInAt != null ? ' · الحضور ${formatTime(info.checkInAt)}' : ''}',
            style: const TextStyle(fontSize: 10.5, color: AppColors.ink500),
          ),
          const SizedBox(height: 6),
          Text(
            pending
                ? 'أبلغت عن وقت انصرافك وسيُعتمد بعد مراجعة المسؤول.'
                : rejected
                ? 'تم رفض طلبك السابق. أعد إرسال وقت الانصراف الصحيح.'
                : 'سجّل وقت مغادرتك الفعلي واذكر سبب عدم تسجيل الانصراف ليتم اعتماده من المسؤول.',
            style: const TextStyle(fontSize: 11, height: 1.55, color: AppColors.ink600),
          ),
          if (pending) ...[
            const SizedBox(height: 4),
            Text(
              'الوقت المُبلَّغ: ${formatTime(request!.claimedCheckOutAt)}',
              style: const TextStyle(fontSize: 10.5, fontWeight: FontWeight.w700, color: AppColors.info600),
            ),
          ],
          if (rejected && (request!.decisionNote ?? '').isNotEmpty) ...[
            const SizedBox(height: 4),
            Text(
              '${request.decisionNote}',
              style: const TextStyle(fontSize: 10.5, color: AppColors.ink600),
            ),
          ],
          if (!pending) ...[
            const SizedBox(height: 8),
            SizedBox(
              width: double.infinity,
              child: FilledButton(
                onPressed: onClaim,
                style: FilledButton.styleFrom(
                  backgroundColor: AppColors.brand500,
                  padding: const EdgeInsets.symmetric(vertical: 10),
                  shape: RoundedRectangleBorder(
                    borderRadius: BorderRadius.circular(12),
                  ),
                ),
                child: Text(
                  rejected ? 'إعادة إرسال وقت الانصراف' : 'تسجيل وقت الانصراف',
                  style: const TextStyle(fontSize: 12.5, fontWeight: FontWeight.w700),
                ),
              ),
            ),
          ],
        ],
      ),
    );
  }
}

/// Opens the bottom sheet where the employee reports the exit time and reason.
/// Returns true when a report was submitted.
Future<bool> showMissedCheckoutSheet(
  BuildContext context, {
  required MissedCheckoutInfo info,
}) async {
  final submitted = await showModalBottomSheet<bool>(
    context: context,
    isScrollControlled: true,
    backgroundColor: Colors.transparent,
    builder: (_) => ChangeNotifierProvider.value(
      value: context.read<AttendanceState>(),
      child: _MissedCheckoutSheet(info: info),
    ),
  );
  return submitted ?? false;
}

class _MissedCheckoutSheet extends StatefulWidget {
  const _MissedCheckoutSheet({required this.info});

  final MissedCheckoutInfo info;

  @override
  State<_MissedCheckoutSheet> createState() => _MissedCheckoutSheetState();
}

class _MissedCheckoutSheetState extends State<_MissedCheckoutSheet> {
  final _reason = TextEditingController();
  late TimeOfDay _time;
  String? _error;
  bool _saving = false;

  @override
  void initState() {
    super.initState();
    final suggested = widget.info.suggestedCheckOut;
    _time = TimeOfDay(hour: suggested.hour, minute: suggested.minute);
    if (widget.info.request?.reason != null) {
      _reason.text = widget.info.request!.reason!;
    }
  }

  @override
  void dispose() {
    _reason.dispose();
    super.dispose();
  }

  String _fmt(TimeOfDay value) =>
      '${value.hour.toString().padLeft(2, '0')}:'
      '${value.minute.toString().padLeft(2, '0')}';

  Future<void> _pickTime() async {
    final picked = await showTimePicker(
      context: context,
      initialTime: _time,
      builder: (context, child) => Theme(
        data: Theme.of(context).copyWith(
          colorScheme: const ColorScheme.light(
            primary: AppColors.brand600,
            onPrimary: Colors.white,
          ),
        ),
        child: child!,
      ),
    );
    if (picked != null) setState(() => _time = picked);
  }

  Future<void> _submit() async {
    final reason = _reason.text.trim();
    if (reason.length < 5) {
      setState(() => _error = 'اكتب سبباً واضحاً (5 أحرف على الأقل).');
      return;
    }

    setState(() {
      _error = null;
      _saving = true;
    });

    try {
      final message = await context.read<AttendanceState>().submitMissedCheckout(
        checkOutTime: _fmt(_time),
        reason: reason,
      );
      if (!mounted) return;
      Navigator.of(context).pop(true);
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text(message), backgroundColor: AppColors.success600),
      );
    } on ApiException catch (e) {
      if (!mounted) return;
      setState(() {
        _error = e.message;
        _saving = false;
      });
    }
  }

  @override
  Widget build(BuildContext context) {
    final info = widget.info;
    final bottomInset = MediaQuery.of(context).viewInsets.bottom;

    return Padding(
      padding: EdgeInsets.only(bottom: bottomInset),
      child: Container(
        decoration: const BoxDecoration(
          color: AppColors.white,
          borderRadius: BorderRadius.vertical(top: Radius.circular(22)),
        ),
        padding: const EdgeInsets.fromLTRB(16, 10, 16, 20),
        child: SafeArea(
          top: false,
          child: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Center(
                child: Container(
                  width: 42,
                  height: 4,
                  margin: const EdgeInsets.only(bottom: 12),
                  decoration: BoxDecoration(
                    color: AppColors.ink200,
                    borderRadius: BorderRadius.circular(2),
                  ),
                ),
              ),
              const Text(
                'تسجيل وقت الانصراف',
                style: TextStyle(fontSize: 15, fontWeight: FontWeight.w800),
              ),
              const SizedBox(height: 4),
              Text(
                'يوم ${formatDate(info.workDate)}'
                '${info.checkInAt != null ? ' · الحضور ${formatTime(info.checkInAt)}' : ''}',
                style: const TextStyle(fontSize: 11.5, color: AppColors.ink500),
              ),
              const SizedBox(height: 14),
              const MSectionHeader(title: 'وقت الانصراف الفعلي'),
              InkWell(
                onTap: _pickTime,
                borderRadius: BorderRadius.circular(12),
                child: Container(
                  padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 13),
                  decoration: BoxDecoration(
                    color: AppColors.ink50,
                    borderRadius: BorderRadius.circular(12),
                    border: Border.all(color: AppColors.ink150),
                  ),
                  child: Row(
                    children: [
                      const Icon(Icons.schedule_rounded, size: 18, color: AppColors.brand600),
                      const SizedBox(width: 9),
                      Text(
                        _fmt(_time),
                        style: const TextStyle(
                          fontSize: 15,
                          fontWeight: FontWeight.w800,
                          color: AppColors.ink800,
                        ),
                      ),
                      const Spacer(),
                      const Icon(Icons.edit_outlined, size: 16, color: AppColors.ink400),
                    ],
                  ),
                ),
              ),
              const SizedBox(height: 14),
              const MSectionHeader(title: 'سبب عدم تسجيل الانصراف'),
              TextField(
                controller: _reason,
                maxLines: 3,
                maxLength: 500,
                decoration: InputDecoration(
                  hintText: context.tr(
                    'مثال: انتهى الدوام وانشغلت ولم أتمكن من تسجيل الانصراف.',
                  ),
                ),
              ),
              if (_error != null) ...[
                const SizedBox(height: 6),
                Container(
                  padding: const EdgeInsets.all(11),
                  decoration: BoxDecoration(
                    color: AppColors.danger100,
                    borderRadius: BorderRadius.circular(11),
                  ),
                  child: Row(
                    children: [
                      const Icon(Icons.error_outline_rounded, size: 16, color: AppColors.danger600),
                      const SizedBox(width: 7),
                      Expanded(
                        child: Text(
                          _error!,
                          style: const TextStyle(fontSize: 11, color: AppColors.danger600),
                        ),
                      ),
                    ],
                  ),
                ),
              ],
              const SizedBox(height: 14),
              SizedBox(
                width: double.infinity,
                child: FilledButton(
                  onPressed: _saving ? null : _submit,
                  style: FilledButton.styleFrom(
                    backgroundColor: AppColors.brand500,
                    padding: const EdgeInsets.symmetric(vertical: 14),
                    shape: RoundedRectangleBorder(
                      borderRadius: BorderRadius.circular(13),
                    ),
                  ),
                  child: Text(
                    _saving ? 'جارٍ الإرسال…' : 'إرسال للمراجعة',
                    style: const TextStyle(fontSize: 13.5, fontWeight: FontWeight.w800),
                  ),
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }
}
