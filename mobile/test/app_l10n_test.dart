import 'package:flutter_test/flutter_test.dart';
import 'package:maggadit_hr/core/i18n/app_l10n.dart';

void main() {
  const arabic = AppL10n('ar');
  const english = AppL10n('en');

  test('arabic keeps the authored copy', () {
    expect(arabic.translate('تسجيل الحضور'), 'تسجيل الحضور');
  });

  test('english translates known labels', () {
    expect(english.translate('تسجيل الحضور'), 'Check in');
    expect(english.translate('الإشعارات'), 'Notifications');
    expect(english.translate('الرئيسية'), 'Home');
  });

  test('english translates interpolated counters', () {
    expect(english.translate('3 إشعار غير مقروء'), '3 unread notifications');
    expect(english.translate('12 يوم متبقٍ'), '12 days left');
    expect(english.translate('تأخير 7 د'), 'Late 7 min');
    expect(english.translate('الفرع الأول · 100م'), 'الفرع الأول · 100 m');
  });

  test('unknown arabic falls back to the source string', () {
    expect(english.translate('نص غير مترجم'), 'نص غير مترجم');
  });
}
