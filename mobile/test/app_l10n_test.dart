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

  test('english translates statuses and leave labels', () {
    expect(english.translate('حاضر'), 'Present');
    expect(english.translate('دوام غير مكتمل'), 'Incomplete shift');
    expect(english.translate('نصف يوم'), 'Half day');
    expect(english.translate('عطلة رسمية'), 'Official holiday');
    expect(english.translate('ملغي'), 'Cancelled');
  });

  test('english translates compound record summaries', () {
    expect(
      english.translate('عمل 8 س · تأخير 5 د · إضافي 30 د'),
      'Worked 8 h · Late 5 min · Overtime 30 min',
    );
  });

  test('english translates geofence and accuracy messages', () {
    expect(
      english.translate(
        'أنت خارج نطاق جميع مواقع العمل المسندة لك. اقترب من الموقع لمسافة 100 متر أو أقل.',
      ),
      'You are outside every work site assigned to you. Move within 100 m.',
    );
    expect(
      english.translate(
        'دقة الموقع ضعيفة (45 م) والحد المسموح 30 م. أعد المحاولة في مكان مفتوح.',
      ),
      'GPS accuracy is poor (45 m) and the allowed limit is 30 m. Retry in an open area.',
    );
  });

  test('english translates the redesigned attendance and leave strings', () {
    expect(english.translate('المسافة 24 م · النطاق 100 م'), 'Distance 24 m · Radius 100 m');
    expect(english.translate('± 12 م'), '± 12 m');
    expect(english.translate('أنت داخل النطاق'), 'Inside geofence');
    expect(english.translate('تم الانصراف اليوم'), 'Checked out today');
    expect(english.translate('الرصيد كافٍ'), 'Balance is sufficient');
    expect(english.translate('قيد الانتظار · 1'), 'Pending · 1');
    expect(english.translate('تخصم 4 ساعات من الرصيد'), 'Deducts 4 hours from the balance');
    expect(
      english.translate('تم الخصم من الرصيد · اعتماد سارة المهدي'),
      'Deducted from balance · approved by سارة المهدي',
    );
    expect(
      english.translate('سبب الرفض: تداخل مع فترة إغلاق المخزن'),
      'Rejection reason: تداخل مع فترة إغلاق المخزن',
    );
    expect(
      english.translate(
        'أنت على بُعد 240 متراً من المقر الرئيسي. اقترب 140 متراً على الأقل لتصبح داخل النطاق المسموح (100 م).',
      ),
      'You are 240 m away from المقر الرئيسي. Move at least 140 m closer to be inside the allowed radius (100 m).',
    );
  });

  test('english translates list counters and permit details', () {
    expect(english.translate('المقروءة (4)'), 'Read (4)');
    expect(english.translate('غير المقروءة (4)'), 'Unread (4)');
    expect(english.translate('مدة الإذن: 60 دقيقة'), 'Permit duration: 60 min');
  });

  test('unknown arabic falls back to the source string', () {
    expect(english.translate('نص غير مترجم'), 'نص غير مترجم');
  });

  test('english translates notification prompt and approval stages', () {
    expect(english.translate('تفعيل الإشعارات'), 'Enable notifications');
    expect(english.translate('تفعيل الآن'), 'Enable now');
    expect(english.translate('ليس الآن'), 'Not now');
    expect(english.translate('المدير'), 'Manager');
    expect(english.translate('الموارد البشرية'), 'HR');
  });
}
