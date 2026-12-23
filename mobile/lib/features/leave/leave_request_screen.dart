import 'package:flutter/material.dart' hide Text;
import 'package:provider/provider.dart';
import '../../core/i18n/app_l10n.dart';
import '../../core/i18n/tr_text.dart';

import '../../core/api/api_exception.dart';
import '../../core/theme/app_colors.dart';
import '../../core/utils/format.dart';
import '../../core/widgets/m_card.dart';
import '../../core/widgets/m_header.dart';
import '../../models/hr_models.dart';
import '../../state/leave_state.dart';

class LeaveRequestScreen extends StatefulWidget {
  const LeaveRequestScreen({super.key});

  @override
  State<LeaveRequestScreen> createState() => _LeaveRequestScreenState();
}

class _LeaveRequestScreenState extends State<LeaveRequestScreen> {
  final _reason = TextEditingController();
  final _hours = TextEditingController(text: '4');

  LeaveTypeOption? _type;
  DateTime _start = DateTime.now().add(const Duration(days: 1));
  DateTime _end = DateTime.now().add(const Duration(days: 1));
  String _unit = 'days';
  String? _error;

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback((_) {
      final state = context.read<LeaveState>();
      if (state.types.isEmpty) state.load();
      if (state.types.isNotEmpty) {
        setState(() => _type = state.types.first);
      }
    });
  }

  @override
  void dispose() {
    _reason.dispose();
    _hours.dispose();
    super.dispose();
  }

  Future<void> _pickDate({required bool start}) async {
    final picked = await showDatePicker(
      context: context,
      initialDate: start ? _start : _end,
      firstDate: DateTime.now().subtract(const Duration(days: 30)),
      lastDate: DateTime.now().add(const Duration(days: 365)),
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
    if (picked == null) return;
    setState(() {
      if (start) {
        _start = picked;
        if (_end.isBefore(_start)) _end = _start;
      } else {
        _end = picked;
      }
    });
  }

  Future<void> _submit() async {
    final state = context.read<LeaveState>();
    if (_type == null) {
      setState(() => _error = 'اختر نوع الإجازة.');
      return;
    }
    if (_unit == 'hours' && (double.tryParse(_hours.text) ?? 0) <= 0) {
      setState(() => _error = 'أدخل عدد ساعات صحيحاً.');
      return;
    }
    setState(() => _error = null);

    try {
      await state.submit(
        leaveTypeId: _type!.id,
        startDate: _start,
        endDate: _unit == 'hours' ? _start : _end,
        unit: _unit,
        reason: _reason.text.trim(),
        hours: _unit == 'hours' ? double.tryParse(_hours.text) : null,
      );
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(
          content: Text('تم تقديم الطلب بنجاح وهو قيد الموافقة.'),
          backgroundColor: AppColors.success600,
        ),
      );
      Navigator.of(context).pop(true);
    } on ApiException catch (e) {
      if (!mounted) return;
      setState(() => _error = e.message);
    }
  }

  @override
  Widget build(BuildContext context) {
    final state = context.watch<LeaveState>();
    final balance = state.balances
        .where((b) => b.typeId == _type?.id)
        .firstOrNull;

    return Scaffold(
      body: ListView(
        padding: EdgeInsets.zero,
        children: [
          MHeader(
            title: 'طلب إجازة جديدة',
            subtitle: 'سيُخصم الرصيد عند الاعتماد فقط',
            showBack: true,
          ),
          Padding(
            padding: const EdgeInsets.fromLTRB(16, 16, 16, 28),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                if (balance != null)
                  Padding(
                    padding: const EdgeInsets.only(bottom: 14),
                    child: MCard(
                      color: AppColors.brand50,
                      borderColor: AppColors.brand100,
                      child: Row(
                        children: [
                          const Icon(
                            Icons.account_balance_wallet_outlined,
                            size: 18,
                            color: AppColors.brand600,
                          ),
                          const SizedBox(width: 8),
                          Expanded(
                            child: Text(
                              'رصيدك من ${balance.type}',
                              style: const TextStyle(
                                fontSize: 12,
                                color: AppColors.brand700,
                                fontWeight: FontWeight.w600,
                              ),
                            ),
                          ),
                          Text(
                            '${numberLabel(balance.balanceDays)} يوم',
                            style: const TextStyle(
                              fontSize: 13,
                              fontWeight: FontWeight.w800,
                              color: AppColors.brand700,
                            ),
                          ),
                        ],
                      ),
                    ),
                  ),
                const MSectionHeader(title: 'نوع الإجازة'),
                DropdownButtonFormField<LeaveTypeOption>(
                  initialValue: _type,
                  isExpanded: true,
                  decoration: const InputDecoration(
                    prefixIcon: Icon(
                      Icons.event_available_outlined,
                      size: 19,
                      color: AppColors.ink400,
                    ),
                  ),
                  items: state.types
                      .map(
                        (type) => DropdownMenuItem(
                          value: type,
                          child: Text(
                            type.name,
                            style: const TextStyle(fontSize: 13),
                          ),
                        ),
                      )
                      .toList(),
                  onChanged: (value) => setState(() => _type = value),
                ),
                const SizedBox(height: 16),
                const MSectionHeader(title: 'مدة الإجازة'),
                Row(
                  children: [
                    Expanded(
                      child: _UnitChip(
                        label: 'أيام',
                        value: 'days',
                        group: _unit,
                        onTap: (v) => setState(() => _unit = v),
                      ),
                    ),
                    const SizedBox(width: 8),
                    Expanded(
                      child: _UnitChip(
                        label: 'نصف يوم',
                        value: 'half_day',
                        group: _unit,
                        onTap: (v) => setState(() => _unit = v),
                      ),
                    ),
                    const SizedBox(width: 8),
                    Expanded(
                      child: _UnitChip(
                        label: 'ساعات',
                        value: 'hours',
                        group: _unit,
                        onTap: (v) => setState(() => _unit = v),
                      ),
                    ),
                  ],
                ),
                const SizedBox(height: 14),
                Row(
                  children: [
                    Expanded(
                      child: _DateField(
                        label: _unit == 'hours' ? 'التاريخ' : 'من تاريخ',
                        value: formatDate(_start),
                        onTap: () => _pickDate(start: true),
                      ),
                    ),
                    if (_unit != 'hours') ...[
                      const SizedBox(width: 10),
                      Expanded(
                        child: _DateField(
                          label: 'إلى تاريخ',
                          value: formatDate(_end),
                          onTap: () => _pickDate(start: false),
                        ),
                      ),
                    ] else ...[
                      const SizedBox(width: 10),
                      Expanded(
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            const Padding(
                              padding: EdgeInsets.only(bottom: 6),
                              child: Text(
                                'عدد الساعات',
                                style: TextStyle(
                                  fontSize: 11.5,
                                  fontWeight: FontWeight.w700,
                                  color: AppColors.ink600,
                                ),
                              ),
                            ),
                            TextField(
                              controller: _hours,
                              keyboardType:
                                  const TextInputType.numberWithOptions(
                                    decimal: true,
                                  ),
                              decoration: const InputDecoration(
                                suffixText: 'ساعة',
                              ),
                            ),
                          ],
                        ),
                      ),
                    ],
                  ],
                ),
                const SizedBox(height: 16),
                const MSectionHeader(title: 'سبب الإجازة'),
                TextField(
                  controller: _reason,
                  maxLines: 3,
                  decoration: InputDecoration(
                    hintText: context.tr('اكتب سبباً موجزاً…'),
                  ),
                ),
                const SizedBox(height: 14),
                Container(
                  padding: const EdgeInsets.all(11),
                  decoration: BoxDecoration(
                    color: AppColors.info100,
                    borderRadius: BorderRadius.circular(11),
                  ),
                  child: const Row(
                    children: [
                      Icon(
                        Icons.attachment_rounded,
                        size: 16,
                        color: AppColors.info600,
                      ),
                      SizedBox(width: 8),
                      Expanded(
                        child: Text(
                          'يمكن إرفاق مستند (تقرير طبي مثلاً) من تطبيق الإصدار الكامل عبر رفع الملفات.',
                          style: TextStyle(
                            fontSize: 10.5,
                            color: AppColors.info600,
                            height: 1.5,
                          ),
                        ),
                      ),
                    ],
                  ),
                ),
                if (_error != null) ...[
                  const SizedBox(height: 12),
                  Container(
                    padding: const EdgeInsets.all(11),
                    decoration: BoxDecoration(
                      color: AppColors.danger100,
                      borderRadius: BorderRadius.circular(11),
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
                            _error!,
                            style: const TextStyle(
                              fontSize: 11.5,
                              color: AppColors.danger600,
                            ),
                          ),
                        ),
                      ],
                    ),
                  ),
                ],
                const SizedBox(height: 18),
                FilledButton(
                  onPressed: state.submitting ? null : _submit,
                  child: state.submitting
                      ? const SizedBox(
                          width: 20,
                          height: 20,
                          child: CircularProgressIndicator(
                            strokeWidth: 2.2,
                            color: Colors.white,
                          ),
                        )
                      : const Text('تقديم الطلب'),
                ),
                const SizedBox(height: 10),
                const Center(
                  child: Text(
                    'المسار: المدير المباشر ← الموارد البشرية',
                    style: TextStyle(fontSize: 10.5, color: AppColors.ink400),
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

class _UnitChip extends StatelessWidget {
  const _UnitChip({
    required this.label,
    required this.value,
    required this.group,
    required this.onTap,
  });

  final String label;
  final String value;
  final String group;
  final ValueChanged<String> onTap;

  @override
  Widget build(BuildContext context) {
    final active = group == value;
    return GestureDetector(
      onTap: () => onTap(value),
      child: Container(
        padding: const EdgeInsets.symmetric(vertical: 11),
        alignment: Alignment.center,
        decoration: BoxDecoration(
          color: active ? AppColors.brand100 : AppColors.white,
          borderRadius: BorderRadius.circular(11),
          border: Border.all(
            color: active ? AppColors.brand300 : AppColors.ink150,
          ),
        ),
        child: Text(
          label,
          style: TextStyle(
            fontSize: 12,
            fontWeight: FontWeight.w700,
            color: active ? AppColors.brand700 : AppColors.ink500,
          ),
        ),
      ),
    );
  }
}

class _DateField extends StatelessWidget {
  const _DateField({
    required this.label,
    required this.value,
    required this.onTap,
  });

  final String label;
  final String value;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Padding(
          padding: const EdgeInsets.only(bottom: 6),
          child: Text(
            label,
            style: const TextStyle(
              fontSize: 11.5,
              fontWeight: FontWeight.w700,
              color: AppColors.ink600,
            ),
          ),
        ),
        InkWell(
          onTap: onTap,
          borderRadius: BorderRadius.circular(12),
          child: Container(
            padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 14),
            decoration: BoxDecoration(
              color: AppColors.white,
              borderRadius: BorderRadius.circular(12),
              border: Border.all(color: AppColors.ink150),
            ),
            child: Row(
              children: [
                Expanded(
                  child: Text(value, style: const TextStyle(fontSize: 12.5)),
                ),
                const Icon(
                  Icons.calendar_month_outlined,
                  size: 17,
                  color: AppColors.ink400,
                ),
              ],
            ),
          ),
        ),
      ],
    );
  }
}
