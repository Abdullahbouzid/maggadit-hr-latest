import 'package:file_picker/file_picker.dart';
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
import '../../state/auth_state.dart';
import '../../state/leave_state.dart';

class LeaveRequestScreen extends StatefulWidget {
  const LeaveRequestScreen({super.key});

  @override
  State<LeaveRequestScreen> createState() => _LeaveRequestScreenState();
}

class _LeaveRequestScreenState extends State<LeaveRequestScreen> {
  static const _maxAttachmentBytes = 5 * 1024 * 1024;
  static const _allowedExtensions = ['pdf', 'jpg', 'jpeg', 'png'];

  final _reason = TextEditingController();
  final _hours = TextEditingController(text: '4');

  LeaveTypeOption? _type;
  DateTime _start = DateTime.now().add(const Duration(days: 1));
  DateTime _end = DateTime.now().add(const Duration(days: 1));
  String _unit = 'days';
  String? _error;
  String? _attachmentName;
  List<int>? _attachmentBytes;

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback((_) {
      final state = context.read<LeaveState>();
      if (state.types.isEmpty) state.load();
      if (state.types.isNotEmpty && _type == null) {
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

  double get _dailyHours =>
      context.read<AuthState>().employee?.dailyHours ?? 8;

  void _setUnit(String unit) {
    setState(() {
      _unit = unit;
      if (unit == 'half_day') _end = _start;
      if (unit == 'hours' && _end.isBefore(_start)) _end = _start;
    });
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
        _end = picked.isBefore(_start) ? _start : picked;
      }
    });
  }

  Future<void> _pickAttachment() async {
    try {
      final file = await FilePicker.pickFile(
        type: FileType.custom,
        allowedExtensions: _allowedExtensions,
      );
      if (file == null) return;
      final name = file.name;
      final ext = (file.extension ?? '').toLowerCase();
      if (!_allowedExtensions.contains(ext)) {
        setState(() => _error = 'نوع الملف غير مدعوم. المسموح: PDF أو صورة.');
        return;
      }
      final size = await file.length() ?? 0;
      if (size > _maxAttachmentBytes) {
        setState(() => _error = 'حجم الملف أكبر من 5MB.');
        return;
      }
      final bytes = await file.readAsBytes();
      if (!mounted) return;
      setState(() {
        _attachmentName = name;
        _attachmentBytes = bytes;
        _error = null;
      });
    } catch (_) {
      if (!mounted) return;
      setState(() => _error = 'تعذّر اختيار الملف. أعد المحاولة.');
    }
  }

  /// Working days preview for the selected range (Friday/Saturday weekend).
  /// The server recomputes the final count using the employee's schedule and
  /// official holidays.
  double get _requestedDays {
    if (_unit == 'half_day') return 0.5;
    if (_unit == 'hours') {
      final hours = double.tryParse(_hours.text) ?? 0;
      return _dailyHours <= 0 ? 0 : hours / _dailyHours;
    }

    var count = 0;
    var cursor = DateTime(_start.year, _start.month, _start.day);
    final last = DateTime(_end.year, _end.month, _end.day);
    while (!cursor.isAfter(last)) {
      if (cursor.weekday != DateTime.friday &&
          cursor.weekday != DateTime.saturday) {
        count++;
      }
      cursor = cursor.add(const Duration(days: 1));
    }
    return count.toDouble();
  }

  String get _summaryLabel {
    if (_unit == 'half_day') return 'نصف يوم';
    if (_unit == 'hours') {
      final hours = double.tryParse(_hours.text) ?? 0;
      return '${numberLabel(hours)} ساعة';
    }
    final days = _requestedDays;
    if (days <= 0) return 'لا توجد أيام عمل في الفترة';
    return '${numberLabel(days)} ${days == 1 ? 'يوم عمل' : 'أيام عمل'}';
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
    if (_unit != 'hours' && _requestedDays <= 0) {
      setState(() => _error = 'الفترة المحددة لا تحتوي على أيام عمل.');
      return;
    }
    if (_reason.text.trim().isEmpty) {
      setState(() => _error = 'اذكر سبب الإجازة.');
      return;
    }
    setState(() => _error = null);

    try {
      await state.submit(
        leaveTypeId: _type!.id,
        startDate: _start,
        endDate: _unit == 'hours' || _unit == 'half_day' ? _start : _end,
        unit: _unit,
        reason: _reason.text.trim(),
        hours: _unit == 'hours' ? double.tryParse(_hours.text) : null,
        attachmentBytes: _attachmentBytes,
        attachmentName: _attachmentName,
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
    final remainingAfter = balance == null
        ? null
        : (balance.balanceDays - _requestedDays);
    final deducts = _type?.deductsBalance ?? true;
    final hasEnough = remainingAfter != null && remainingAfter >= 0;

    return Scaffold(
      backgroundColor: AppColors.bg,
      body: ListView(
        padding: EdgeInsets.zero,
        children: [
          MHeader(
            title: 'طلب إجازة',
            subtitle: balance == null
                ? 'سيُخصم الرصيد عند الاعتماد فقط'
                : 'الرصيد المتاح: ${numberLabel(balance.balanceDays)} يوم',
            showBack: true,
          ),
          Padding(
            padding: const EdgeInsets.fromLTRB(16, 14, 16, 28),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                const _FieldLabel('نوع الإجازة'),
                if (state.types.isEmpty)
                  const Text(
                    'لا توجد أنواع إجازات متاحة حالياً.',
                    style: TextStyle(fontSize: 12, color: AppColors.ink400),
                  )
                else
                  Wrap(
                    spacing: 6,
                    runSpacing: 8,
                    children: [
                      for (final type in state.types)
                        _ChoiceChip(
                          label: _shortTypeName(type.name),
                          selected: type.id == _type?.id,
                          onTap: () => setState(() => _type = type),
                        ),
                    ],
                  ),
                const SizedBox(height: 14),
                if (_unit == 'hours')
                  Row(
                    crossAxisAlignment: CrossAxisAlignment.end,
                    children: [
                      Expanded(
                        child: _DateField(
                          label: 'التاريخ',
                          value: formatSlashDate(_start),
                          onTap: () => _pickDate(start: true),
                        ),
                      ),
                      const SizedBox(width: 9),
                      Expanded(
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            const _FieldLabel('عدد الساعات'),
                            TextField(
                              controller: _hours,
                              keyboardType:
                                  const TextInputType.numberWithOptions(
                                    decimal: true,
                                  ),
                              onChanged: (_) => setState(() {}),
                              decoration: const InputDecoration(
                                suffixText: 'ساعة',
                              ),
                            ),
                          ],
                        ),
                      ),
                    ],
                  )
                else if (_unit == 'half_day')
                  _DateField(
                    label: 'تاريخ الإجازة',
                    value: formatSlashDate(_start),
                    onTap: () => _pickDate(start: true),
                  )
                else
                  Row(
                    children: [
                      Expanded(
                        child: _DateField(
                          label: 'من تاريخ',
                          value: formatSlashDate(_start),
                          onTap: () => _pickDate(start: true),
                        ),
                      ),
                      const SizedBox(width: 9),
                      Expanded(
                        child: _DateField(
                          label: 'إلى تاريخ',
                          value: formatSlashDate(_end),
                          onTap: () => _pickDate(start: false),
                        ),
                      ),
                    ],
                  ),
                const SizedBox(height: 12),
                MCard(
                  color: AppColors.brand50,
                  borderColor: AppColors.brand200,
                  padding: const EdgeInsets.symmetric(
                    horizontal: 13,
                    vertical: 11,
                  ),
                  child: Row(
                    children: [
                      const Icon(
                        Icons.calendar_month_rounded,
                        size: 16,
                        color: AppColors.brand700,
                      ),
                      const SizedBox(width: 7),
                      Expanded(
                        child: Text(
                          _summaryLabel,
                          style: const TextStyle(
                            fontSize: 11.5,
                            fontWeight: FontWeight.w700,
                            color: AppColors.brand700,
                          ),
                        ),
                      ),
                      Text(
                        _unit == 'half_day'
                            ? formatSlashDate(_start)
                            : formatDayRange(
                                _start,
                                _unit == 'hours' ? _start : _end,
                              ),
                        style: const TextStyle(
                          fontSize: 10.5,
                          color: AppColors.ink500,
                        ),
                      ),
                    ],
                  ),
                ),
                const SizedBox(height: 12),
                _SwitchCard(
                  title: 'إجازة نصف يوم',
                  subtitle:
                      'تخصم ${numberLabel(_dailyHours / 2)} ساعات من الرصيد',
                  value: _unit == 'half_day',
                  onChanged: (value) =>
                      _setUnit(value ? 'half_day' : 'days'),
                ),
                const SizedBox(height: 8),
                _SwitchCard(
                  title: 'إجازة بالساعات',
                  subtitle: 'حدد عدد الساعات المطلوبة بدل الأيام الكاملة',
                  value: _unit == 'hours',
                  onChanged: (value) => _setUnit(value ? 'hours' : 'days'),
                ),
                const SizedBox(height: 12),
                const _FieldLabel('سبب الإجازة'),
                TextField(
                  controller: _reason,
                  maxLines: 3,
                  decoration: InputDecoration(
                    hintText: context.tr('اكتب سبباً موجزاً…'),
                  ),
                ),
                const SizedBox(height: 12),
                _AttachmentCard(
                  fileName: _attachmentName,
                  onPick: _pickAttachment,
                  onClear: () => setState(() {
                    _attachmentName = null;
                    _attachmentBytes = null;
                  }),
                ),
                if (balance != null) ...[
                  const SizedBox(height: 12),
                  MCard(
                    padding: const EdgeInsets.all(13),
                    child: Row(
                      children: [
                        Expanded(
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              const Text(
                                'الرصيد بعد الاعتماد',
                                style: TextStyle(
                                  fontSize: 10.5,
                                  color: AppColors.ink400,
                                ),
                              ),
                              const SizedBox(height: 2),
                              Text(
                                '${numberLabel(remainingAfter!.clamp(0, double.infinity))} يوم',
                                style: const TextStyle(
                                  fontSize: 16,
                                  fontWeight: FontWeight.w800,
                                ),
                              ),
                            ],
                          ),
                        ),
                        MBadge(
                          !deducts
                              ? 'لا يخصم من الرصيد'
                              : (hasEnough
                                    ? 'الرصيد كافٍ'
                                    : 'الرصيد غير كافٍ'),
                          tone: !deducts
                              ? BadgeTone.info
                              : (hasEnough
                                    ? BadgeTone.success
                                    : BadgeTone.danger),
                        ),
                      ],
                    ),
                  ),
                ],
                if (_error != null) ...[
                  const SizedBox(height: 12),
                  Container(
                    padding: const EdgeInsets.all(11),
                    decoration: BoxDecoration(
                      color: AppColors.danger100,
                      borderRadius: BorderRadius.circular(12),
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
                const SizedBox(height: 14),
                FilledButton.icon(
                  onPressed: state.submitting ? null : _submit,
                  icon: state.submitting
                      ? const SizedBox(
                          width: 18,
                          height: 18,
                          child: CircularProgressIndicator(
                            strokeWidth: 2.2,
                            color: Colors.white,
                          ),
                        )
                      : const Icon(Icons.send_rounded, size: 18),
                  label: const Text('إرسال الطلب'),
                ),
                const SizedBox(height: 9),
                const Center(
                  child: Text(
                    'سيُرسل الطلب إلى المدير المباشر ثم الموارد البشرية',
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

  String _shortTypeName(String name) {
    var value = name.trim();
    if (value.startsWith('إجازة ')) value = value.substring(6);
    if (value.startsWith('اجازة ')) value = value.substring(6);
    return value;
  }
}

class _FieldLabel extends StatelessWidget {
  const _FieldLabel(this.text);

  final String text;

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.only(bottom: 6),
      child: Text(
        text,
        style: const TextStyle(
          fontSize: 11.5,
          fontWeight: FontWeight.w700,
          color: AppColors.ink600,
        ),
      ),
    );
  }
}

class _ChoiceChip extends StatelessWidget {
  const _ChoiceChip({
    required this.label,
    required this.selected,
    required this.onTap,
  });

  final String label;
  final bool selected;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    return GestureDetector(
      onTap: onTap,
      child: Container(
        padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 7),
        decoration: BoxDecoration(
          color: selected ? AppColors.brand500 : AppColors.white,
          borderRadius: BorderRadius.circular(99),
          border: Border.all(
            color: selected ? AppColors.brand500 : AppColors.ink150,
          ),
        ),
        child: Text(
          label,
          style: TextStyle(
            fontSize: 11.5,
            fontWeight: FontWeight.w600,
            color: selected ? Colors.white : AppColors.ink600,
          ),
        ),
      ),
    );
  }
}

class _SwitchCard extends StatelessWidget {
  const _SwitchCard({
    required this.title,
    required this.subtitle,
    required this.value,
    required this.onChanged,
  });

  final String title;
  final String subtitle;
  final bool value;
  final ValueChanged<bool> onChanged;

  @override
  Widget build(BuildContext context) {
    return MCard(
      padding: const EdgeInsets.symmetric(horizontal: 13, vertical: 8),
      child: Row(
        children: [
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  title,
                  style: const TextStyle(
                    fontSize: 12.5,
                    fontWeight: FontWeight.w600,
                  ),
                ),
                const SizedBox(height: 2),
                Text(
                  subtitle,
                  style: const TextStyle(
                    fontSize: 10.5,
                    color: AppColors.ink400,
                  ),
                ),
              ],
            ),
          ),
          Transform.scale(
            scale: 0.82,
            child: Switch(
              value: value,
              onChanged: onChanged,
              activeTrackColor: AppColors.brand500,
              inactiveTrackColor: AppColors.ink200,
              thumbColor: WidgetStateProperty.all(Colors.white),
            ),
          ),
        ],
      ),
    );
  }
}

class _AttachmentCard extends StatelessWidget {
  const _AttachmentCard({
    required this.fileName,
    required this.onPick,
    required this.onClear,
  });

  final String? fileName;
  final VoidCallback onPick;
  final VoidCallback onClear;

  @override
  Widget build(BuildContext context) {
    final attached = fileName != null;
    return MCard(
      padding: const EdgeInsets.symmetric(horizontal: 13, vertical: 11),
      onTap: attached ? null : onPick,
      child: Row(
        children: [
          Container(
            width: 34,
            height: 34,
            decoration: BoxDecoration(
              color: attached ? AppColors.success100 : AppColors.ink50,
              borderRadius: BorderRadius.circular(10),
            ),
            child: Icon(
              attached ? Icons.check_rounded : Icons.attach_file_rounded,
              size: 17,
              color: attached ? AppColors.success600 : AppColors.ink500,
            ),
          ),
          const SizedBox(width: 9),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  attached ? fileName! : 'إرفاق مستند (اختياري)',
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                  style: const TextStyle(
                    fontSize: 11.5,
                    fontWeight: FontWeight.w600,
                  ),
                ),
                const SizedBox(height: 2),
                Text(
                  attached ? 'اضغط على × للإزالة' : 'PDF أو صورة · حتى 5MB',
                  style: const TextStyle(
                    fontSize: 10,
                    color: AppColors.ink400,
                  ),
                ),
              ],
            ),
          ),
          if (attached)
            IconButton(
              onPressed: onClear,
              visualDensity: VisualDensity.compact,
              icon: const Icon(
                Icons.close_rounded,
                size: 18,
                color: AppColors.ink400,
              ),
            )
          else
            const Icon(
              Icons.upload_rounded,
              size: 17,
              color: AppColors.ink300,
            ),
        ],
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
        _FieldLabel(label),
        InkWell(
          onTap: onTap,
          borderRadius: BorderRadius.circular(13),
          child: Container(
            height: 46,
            padding: const EdgeInsets.symmetric(horizontal: 13),
            decoration: BoxDecoration(
              color: AppColors.white,
              borderRadius: BorderRadius.circular(13),
              border: Border.all(color: AppColors.ink200),
            ),
            child: Row(
              children: [
                Expanded(
                  child: Text(
                    value,
                    style: const TextStyle(fontSize: 13.5),
                  ),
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
