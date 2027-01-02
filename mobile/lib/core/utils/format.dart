import 'package:intl/intl.dart';

import '../i18n/app_l10n.dart';

String _localeCode() => activeL10n.code;

bool get _isArabic => activeL10n.isArabic;

String formatTime(DateTime? value) =>
    value == null ? '—' : DateFormat('HH:mm').format(value);

String formatDate(DateTime value) =>
    DateFormat('d MMMM yyyy', _localeCode()).format(value);

String formatShortDate(DateTime value) =>
    DateFormat('d MMM', _localeCode()).format(value);

String formatWeekday(DateTime value) =>
    DateFormat(_isArabic ? 'EEEE، d MMMM yyyy' : 'EEEE, d MMMM yyyy', _localeCode())
        .format(value);

String formatMonthYear(DateTime value) =>
    DateFormat('MMMM yyyy', _localeCode()).format(value);

String formatIsoDate(DateTime value) => DateFormat('yyyy-MM-dd').format(value);

/// 18/12/2026 — used by the leave date inputs (matches the mockup).
String formatSlashDate(DateTime value) => DateFormat('dd/MM/yyyy').format(value);

/// "18 – 22 ديسمبر" or "18 ديسمبر" when the range is a single day.
String formatDayRange(DateTime start, DateTime end) {
  final endLabel = DateFormat('d MMMM', _localeCode()).format(end);
  if (start.year == end.year && start.month == end.month && start.day == end.day) {
    return endLabel;
  }
  return '${start.day} – $endLabel';
}

/// "3 س 20 د" in Arabic, "3 h 20 m" in English — used for durations.
String minutesLabel(int minutes) {
  final hourUnit = _isArabic ? 'س' : 'h';
  final minuteUnit = _isArabic ? 'د' : 'm';
  if (minutes <= 0) return '0 $minuteUnit';
  final hours = minutes ~/ 60;
  final rest = minutes % 60;
  if (hours == 0) return '$rest $minuteUnit';
  if (rest == 0) return '$hours $hourUnit';
  return '$hours $hourUnit $rest $minuteUnit';
}

String hoursLabel(num hours) {
  final value = hours.toDouble();
  final text = value.toStringAsFixed(value % 1 == 0 ? 0 : 1);
  return '$text ${_isArabic ? 'س' : 'h'}';
}

String numberLabel(num value) {
  final asDouble = value.toDouble();
  return asDouble.toStringAsFixed(asDouble % 1 == 0 ? 0 : 1);
}

String daysUntilLabel(DateTime date) {
  final days = DateTime(date.year, date.month, date.day)
      .difference(
        DateTime(DateTime.now().year, DateTime.now().month, DateTime.now().day),
      )
      .inDays;
  if (days == 0) return tr('اليوم');
  if (days == 1) return tr('غداً');
  if (days < 0) return tr('انتهت');
  return _isArabic ? 'بعد $days يوم' : 'in $days days';
}
