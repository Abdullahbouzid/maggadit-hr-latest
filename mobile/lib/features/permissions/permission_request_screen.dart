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
import '../../state/permission_state.dart';

class PermissionRequestScreen extends StatefulWidget {
  const PermissionRequestScreen({super.key});

  @override
  State<PermissionRequestScreen> createState() =>
      _PermissionRequestScreenState();
}

class _PermissionRequestScreenState extends State<PermissionRequestScreen> {
  final _reason = TextEditingController();

  AttendancePermissionTypeOption? _type;
  DateTime _date = DateTime.now();
  TimeOfDay _from = const TimeOfDay(hour: 9, minute: 0);
  TimeOfDay _to = const TimeOfDay(hour: 11, minute: 0);
  String? _error;

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback((_) {
      final state = context.read<PermissionState>();
      if (state.types.isEmpty) state.load();
      if (state.types.isNotEmpty) {
        setState(() => _type = state.types.first);
      }
    });
  }

  @override
  void dispose() {
    _reason.dispose();
    super.dispose();
  }

  int get _minutes {
    var start = _from.hour * 60 + _from.minute;
    var end = _to.hour * 60 + _to.minute;
    if (end <= start) end += 24 * 60;
    return end - start;
  }

  Future<void> _pickDate() async {
    final picked = await showDatePicker(
      context: context,
      initialDate: _date,
      firstDate: DateTime.now().subtract(const Duration(days: 30)),
      lastDate: DateTime.now(),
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
    if (picked != null) setState(() => _date = picked);
  }

  Future<void> _pickTime({required bool start}) async {
    final picked = await showTimePicker(
      context: context,
      initialTime: start ? _from : _to,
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
        _from = picked;
      } else {
        _to = picked;
      }
    });
  }

  Future<void> _submit() async {
    final state = context.read<PermissionState>();
    if (_type == null) {
      setState(() => _error = 'اختر نوع الإذن.');
      return;
    }
    if (_minutes <= 0) {
      setState(() => _error = 'وقت النهاية يجب أن يكون بعد وقت البداية.');
      return;
    }
    final limit = _type!.maxMinutesPerRequest;
    if (limit != null && _minutes > limit) {
      setState(() => _error = 'الحد الأقصى لهذا النوع $limit دقيقة.');
      return;
    }
    setState(() => _error = null);

    try {
      final message = await state.submit(
        typeId: _type!.id,
        workDate: _date,
        fromTime: _time(_from),
        toTime: _time(_to),
        reason: _reason.text.trim(),
      );
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text(message), backgroundColor: AppColors.success600),
      );
      Navigator.of(context).pop(true);
    } on ApiException catch (e) {
      if (!mounted) return;
      setState(() => _error = e.message);
    }
  }

  String _time(TimeOfDay value) =>
      '${value.hour.toString().padLeft(2, '0')}:'
      '${value.minute.toString().padLeft(2, '0')}';

  @override
  Widget build(BuildContext context) {
    final state = context.watch<PermissionState>();

    return Scaffold(
      body: ListView(
        padding: EdgeInsets.zero,
        children: [
          MHeader(
            title: 'طلب إذن جديد',
            subtitle: 'يُخصم التأخير أو الخروج المبكر المغطى بالإذن بعد الاعتماد فقط',
            showBack: true,
          ),
          Padding(
            padding: const EdgeInsets.fromLTRB(16, 16, 16, 28),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                const MSectionHeader(title: 'نوع الإذن'),
                DropdownButtonFormField<AttendancePermissionTypeOption>(
                  initialValue: _type,
                  isExpanded: true,
                  decoration: const InputDecoration(
                    prefixIcon: Icon(
                      Icons.badge_outlined,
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
                if (_type != null) ...[
                  const SizedBox(height: 8),
                  Text(
                    [
                      if (_type!.requiresApproval) 'يحتاج موافقة',
                      if (_type!.maxMinutesPerRequest != null)
                        'حتى ${_type!.maxMinutesPerRequest} دقيقة',
                      if (_type!.maxPerMonth != null)
                        '${_type!.maxPerMonth} مرات شهرياً',
                    ].join(' · '),
                    style: const TextStyle(
                      fontSize: 10.5,
                      color: AppColors.ink500,
                    ),
                  ),
                ],
                const SizedBox(height: 16),
                const MSectionHeader(title: 'التاريخ والوقت'),
                Row(
                  children: [
                    Expanded(
                      child: _Field(
                        label: 'التاريخ',
                        value: formatDate(_date),
                        onTap: _pickDate,
                      ),
                    ),
                    const SizedBox(width: 10),
                    Expanded(
                      child: _Field(
                        label: 'من الساعة',
                        value: _time(_from),
                        onTap: () => _pickTime(start: true),
                      ),
                    ),
                    const SizedBox(width: 10),
                    Expanded(
                      child: _Field(
                        label: 'إلى الساعة',
                        value: _time(_to),
                        onTap: () => _pickTime(start: false),
                      ),
                    ),
                  ],
                ),
                const SizedBox(height: 12),
                MCard(
                  color: AppColors.brand50,
                  borderColor: AppColors.brand100,
                  padding: const EdgeInsets.symmetric(
                    horizontal: 14,
                    vertical: 11,
                  ),
                  child: Row(
                    children: [
                      const Icon(
                        Icons.timer_outlined,
                        size: 17,
                        color: AppColors.brand600,
                      ),
                      const SizedBox(width: 8),
                      Text(
                        'مدة الإذن: $_minutes دقيقة',
                        style: const TextStyle(
                          fontSize: 12,
                          fontWeight: FontWeight.w800,
                          color: AppColors.brand700,
                        ),
                      ),
                    ],
                  ),
                ),
                const SizedBox(height: 16),
                const MSectionHeader(title: 'سبب الإذن'),
                TextField(
                  controller: _reason,
                  maxLines: 3,
                  decoration: InputDecoration(
                    hintText: context.tr('اكتب سبباً موجزاً…'),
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
                              fontSize: 11,
                              color: AppColors.danger600,
                            ),
                          ),
                        ),
                      ],
                    ),
                  ),
                ],
                const SizedBox(height: 18),
                SizedBox(
                  width: double.infinity,
                  child: FilledButton(
                    onPressed: state.submitting ? null : _submit,
                    style: FilledButton.styleFrom(
                      backgroundColor: AppColors.brand500,
                      padding: const EdgeInsets.symmetric(vertical: 14),
                      shape: RoundedRectangleBorder(
                        borderRadius: BorderRadius.circular(13),
                      ),
                    ),
                    child: state.submitting
                        ? const SizedBox(
                            width: 18,
                            height: 18,
                            child: CircularProgressIndicator(
                              strokeWidth: 2,
                              color: Colors.white,
                            ),
                          )
                        : const Text(
                            'إرسال الطلب',
                            style: TextStyle(
                              fontSize: 13.5,
                              fontWeight: FontWeight.w800,
                              fontFamily: 'Tajawal',
                            ),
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
}

class _Field extends StatelessWidget {
  const _Field({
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
            padding: const EdgeInsets.symmetric(horizontal: 11, vertical: 14),
            decoration: BoxDecoration(
              color: AppColors.white,
              borderRadius: BorderRadius.circular(12),
              border: Border.all(color: AppColors.ink150),
            ),
            child: Text(
              value,
              maxLines: 1,
              overflow: TextOverflow.ellipsis,
              style: const TextStyle(
                fontSize: 12,
                fontWeight: FontWeight.w600,
                color: AppColors.ink800,
              ),
            ),
          ),
        ),
      ],
    );
  }
}
