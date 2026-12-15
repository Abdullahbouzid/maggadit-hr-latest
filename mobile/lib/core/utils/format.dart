import 'package:intl/intl.dart';

String formatTime(DateTime? value) =>
    value == null ? '—' : DateFormat('HH:mm').format(value);

String formatDate(DateTime value) =>
    DateFormat('d MMMM yyyy', 'ar').format(value);

String formatShortDate(DateTime value) =>
    DateFormat('d MMM', 'ar').format(value);

String formatWeekday(DateTime value) =>
    DateFormat('EEEE، d MMMM yyyy', 'ar').format(value);

String formatMonthYear(DateTime value) =>
    DateFormat('MMMM yyyy', 'ar').format(value);

String formatIsoDate(DateTime value) => DateFormat('yyyy-MM-dd').format(value);

/// "3 س 20 د" — used for late/overtime/worked durations.
String minutesLabel(int minutes) {
  if (minutes <= 0) return '0 د';
  final hours = minutes ~/ 60;
  final rest = minutes % 60;
  if (hours == 0) return '$rest د';
  if (rest == 0) return '$hours س';
  return '$hours س $rest د';
}

String hoursLabel(num hours) {
  final value = hours.toDouble();
  final text = value.toStringAsFixed(value % 1 == 0 ? 0 : 1);
  return '$text س';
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
  if (days == 0) return 'اليوم';
  if (days == 1) return 'غداً';
  if (days < 0) return 'انتهت';
  return 'بعد $days يوم';
}
