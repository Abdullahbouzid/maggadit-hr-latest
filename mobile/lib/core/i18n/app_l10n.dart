import 'package:flutter/foundation.dart';
import 'package:flutter/widgets.dart';
import 'package:provider/provider.dart';
import 'package:shared_preferences/shared_preferences.dart';

/// App-wide language switch (Arabic / English).
///
/// Screens author their copy in Arabic; [AppL10n.translate] maps those strings
/// to English when the app runs in English. Strings that have no translation
/// yet fall back to the Arabic source instead of showing a key.
class LocaleController extends ChangeNotifier {
  LocaleController({String code = 'ar'}) : _code = code;

  static const storageKey = 'app_locale';
  static const supported = ['ar', 'en'];

  String _code;

  String get code => _code;

  bool get isArabic => _code == 'ar';

  Locale get locale => Locale(_code);

  TextDirection get direction =>
      isArabic ? TextDirection.rtl : TextDirection.ltr;

  AppL10n get l10n => AppL10n(_code);

  Future<void> load() async {
    final prefs = await SharedPreferences.getInstance();
    final stored = prefs.getString(storageKey);
    if (stored != null && supported.contains(stored) && stored != _code) {
      _code = stored;
      notifyListeners();
    }
  }

  Future<void> setLocale(String code) async {
    if (!supported.contains(code) || code == _code) return;
    _code = code;
    notifyListeners();
    final prefs = await SharedPreferences.getInstance();
    await prefs.setString(storageKey, code);
  }

  Future<void> toggle() => setLocale(isArabic ? 'en' : 'ar');
}

class AppL10n {
  const AppL10n(this.code);

  final String code;

  bool get isArabic => code == 'ar';

  String translate(String input) {
    if (isArabic || input.isEmpty) return input;

    final exact = _en[input];
    if (exact != null) return exact;

    for (final rule in _rules) {
      final match = rule.$1.firstMatch(input);
      if (match != null) return rule.$2(match);
    }

    // Interpolated labels keep their Arabic wording rather than a broken key.
    return input;
  }

  static const Map<String, String> _en = {
    'الرئيسية': 'Home',
    'الحضور': 'Attendance',
    'الإجازات': 'Leave',
    'الأذونات': 'Permits',
    'الإشعارات': 'Notifications',
    'حسابي': 'Profile',
    'الملف الشخصي': 'Profile',
    'صباح الخير': 'Good morning',
    'مساء الخير': 'Good evening',
    'ملخص الشهر': 'Month summary',
    'أيام الحضور': 'Present days',
    'التأخير': 'Late',
    'اختصارات سريعة': 'Quick actions',
    'أذوناتي': 'My permits',
    'أذونات معتمدة اليوم': "Today's approved permits",
    'رصيد الإجازات': 'Leave balance',
    'التفاصيل': 'Details',
    'لا توجد أرصدة مسجّلة بعد': 'No balances recorded yet',
    'يوم متبقٍ': 'days left',
    'تسجيل اليوم': "Today's record",
    'تسجيل الحضور': 'Check in',
    'الانصراف': 'Check out',
    'تسجيل الانصراف': 'Check out',
    'أنت في الدوام الآن': "You're on duty now",
    'انتهى دوامك اليوم': 'Your shift ended today',
    'لم تسجل الحضور بعد': "You haven't checked in yet",
    'سيتم التحقق من موقعك على الخادم': 'Your location is verified on the server',
    'داخل الدوام': 'On duty',
    'منتهي': 'Finished',
    'قيد الانتظار': 'Pending',
    'الوقت الحالي': 'Current time',
    'تم إنهاء الدوام اليوم': 'Shift finished today',
    'تسجيل الحضور الآن': 'Check in now',
    'بيانات الموظف': 'Employee details',
    'بيانات الدوام': 'Shift details',
    'موقع العمل': 'Work location',
    'ساعات العمل اليومية': 'Daily working hours',
    'بداية الدوام': 'Shift start',
    'نهاية الدوام': 'Shift end',
    'نطاق الموقع': 'Site radius',
    'نطاق مرسوم': 'Polygon geofence',
    'بيانات التواصل': 'Contact details',
    'البريد الإلكتروني': 'Email',
    'رقم الهاتف': 'Phone number',
    'الإعدادات': 'Settings',
    'اللغة': 'Language',
    'تسجيل الخروج': 'Sign out',
    'العربية': 'Arabic',
    'الإنجليزية': 'English',
    'تعذّر تسجيل الدخول.': 'Could not sign in.',
    'تسجيل الدخول': 'Sign in',
    'أدخل رقمك الوظيفي وكلمة المرور للمتابعة':
        'Enter your employee number and password to continue',
    'الرقم الوظيفي': 'Employee number',
    'الرقم الوظيفي مطلوب': 'Employee number is required',
    'كلمة المرور': 'Password',
    'كلمة المرور مطلوبة': 'Password is required',
    'نسيت كلمة المرور؟': 'Forgot your password?',
    'دخول': 'Sign in',
    'عطلات ليبيا والعطلات المعتمدة من الإدارة':
        'Libyan and company-approved holidays',
    'العطلات الرسمية': 'Official holidays',
    'تعذّر تحميل العطلات': 'Could not load holidays',
    'لا توجد عطلات مسجّلة': 'No holidays recorded',
    'العطلة القادمة': 'Upcoming holiday',
    'التقويم': 'Calendar',
    'تسجيل الحضور والانصراف': 'Check in / check out',
    'جارٍ تحميل موقع العمل…': 'Loading work location…',
    'النطاق الجغرافي': 'Geofence',
    'بانتظار الموقع': 'Waiting for location',
    'داخل النطاق': 'Inside the geofence',
    'خارج النطاق': 'Outside the geofence',
    'المسافة عن الموقع': 'Distance to site',
    'المسافة إلى الحد': 'Distance to boundary',
    'نوع النطاق': 'Geofence type',
    'نطاق مضلع': 'Polygon geofence',
    'نطاق السماح': 'Allowed radius',
    'رسم دقيق': 'Exact outline',
    'دقة GPS / الحد': 'GPS accuracy / limit',
    'إعادة المحاولة': 'Retry',
    'دقة GPS الحالية': 'Current GPS accuracy',
    'وأعلى من الحد المسموح': 'is above the allowed limit',
    'اقترب من نافذة أو اخرج لمكان مفتوح قبل التسجيل.':
        'Move near a window or go outdoors before punching.',
    'مواقع العمل المسندة': 'Assigned work locations',
    'يمكنك البصم من أقرب موقع مسند لك ضمن نطاقه.':
        'Pick the assigned site you are standing in.',
    'الحضور مسجّل': 'Checked in',
    'الانصراف مسجّل': 'Checked out',
    'سجل اليوم': "Today's log",
    'وقت الحضور': 'Check-in time',
    'وقت الانصراف': 'Check-out time',
    'ساعات العمل': 'Working hours',
    'دقائق التأخير': 'Late minutes',
    'العمل الإضافي': 'Overtime',
    'طريقة التسجيل': 'Punch method',
    'تسجيل يدوي من الإدارة': 'Manual entry by admin',
    'المسافة عند الحضور': 'Distance at check-in',
    'لا يوجد تسجيل حضور لهذا اليوم': 'No attendance record for today',
    'اضغط «تسجيل الحضور» بعد التأكد من وجودك داخل نطاق موقع العمل':
        'Tap "Check in" once you are inside the site geofence',
    'يُحسب الوقت على الخادم، ويُرفض أي تسجيل خارج النطاق أو بموقع وهمي. محاولات الرفض تُسجَّل للمراجعة الإدارية.':
        'Time is calculated on the server. Punches outside the geofence or from a mock location are rejected and logged for review.',
    'سجل الحضور والانصراف': 'Attendance log',
    'أيام العمل': 'Working days',
    'إجمالي الساعات': 'Total hours',
    'الإضافي': 'Overtime',
    'السجل اليومي': 'Daily log',
    'لا توجد سجلات لهذا الشهر': 'No records for this month',
    'كل الإشعارات مقروءة': 'All notifications are read',
    'لا توجد إشعارات': 'No notifications',
    'ستصلك إشعارات الحضور والإجازات هنا':
        'Attendance and leave notifications will appear here',
    'إعلانات الإجازات': 'Leave announcements',
    'الكل': 'All',
    'غير المقروءة': 'Unread',
    'المقروءة': 'Read',
    'تحديد الكل كمقروء': 'Mark all as read',
    'سياسة الخصوصية': 'Privacy policy',
    'السياسات والخصوصية': 'Policies & privacy',
    'كيف نتعامل مع بياناتك': 'How we handle your data',
    'ماغاديت للصناعات الغذائية': 'Maggadit for Food Industries',
    'الدعم': 'Support',
    'حقوقك': 'Your rights',
    'رصيدي': 'My balance',
    'لا توجد أرصدة إجازات بعد': 'No leave balance yet',
    'يشمل التحويل بين الأيام والساعات': 'Includes day/hour conversion',
    'تراجع': 'Back',
    'تم إلغاء الطلب.': 'Request cancelled.',
    'لا توجد طلبات إجازة': 'No leave requests',
    'اضغط «طلب إجازة» لتقديم طلب جديد':
        'Tap "New leave request" to submit one',
    'المدير المباشر ← الموارد البشرية': 'Direct manager ← HR',
    'اختر نوع الإجازة.': 'Choose a leave type.',
    'أدخل عدد ساعات صحيحاً.': 'Enter a valid number of hours.',
    'تم تقديم الطلب بنجاح وهو قيد الموافقة.':
        'Request submitted and is awaiting approval.',
    'طلب إجازة': 'New leave request',
    'طلب إجازة جديدة': 'New leave request',
    'سيُخصم الرصيد عند الاعتماد فقط':
        'Balance is deducted only after approval',
    'نوع الإجازة': 'Leave type',
    'مدة الإجازة': 'Duration',
    'أيام': 'Days',
    'نصف يوم': 'Half day',
    'ساعات': 'Hours',
    'من تاريخ': 'From date',
    'إلى تاريخ': 'To date',
    'عدد الساعات': 'Hours count',
    'سبب الإجازة': 'Reason',
    'يمكن إرفاق مستند (تقرير طبي مثلاً) من تطبيق الإصدار الكامل عبر رفع الملفات.':
        'Attachments (e.g. a medical report) are available in the full release through file upload.',
    'تقديم الطلب': 'Submit request',
    'المسار: المدير المباشر ← الموارد البشرية':
        'Path: direct manager ← HR',
    'ساعة': 'hour',
    'تم إلغاء الإذن.': 'Permit cancelled.',
    'طلب إذن': 'New permit',
    'إلغاء': 'Cancel',
    'اختر نوع الإذن.': 'Choose a permit type.',
    'وقت النهاية يجب أن يكون بعد وقت البداية.':
        'End time must be after start time.',
    'طلب إذن جديد': 'New permit request',
    'يُخصم التأخير أو الخروج المبكر المغطى بالإذن بعد الاعتماد فقط':
        'Covered late arrival or early leave is waived only after approval',
    'نوع الإذن': 'Permit type',
    'يحتاج موافقة': 'Requires approval',
    'التاريخ والوقت': 'Date & time',
    'من الساعة': 'From',
    'إلى الساعة': 'To',
    'سبب الإذن': 'Permit reason',
    'إرسال الطلب': 'Send request',
    'إلغاء الطلب': 'Cancel request',
    'خدمة الموقع (GPS) غير مفعّلة على جهازك.':
        'Location services (GPS) are disabled on your device.',
    'تم رفض صلاحية الموقع. لا يمكن تسجيل الحضور بدونها.':
        'Location permission was denied; punching requires it.',
    'تعذّر تحديد موقعك الحالي. تأكد من تشغيل GPS وأعد المحاولة.':
        'Could not determine your location. Enable GPS and try again.',
    'تعذّر قراءة موقعك. تأكد من تشغيل GPS وأعد المحاولة.':
        'Could not read your location. Enable GPS and try again.',
    'اكتب سبباً موجزاً…': 'Write a short reason…',
    'التاريخ': 'Date',
    'سجل الحضور': 'Attendance history',
    'حضورك وإجازاتك\nفي مكان واحد': 'Attendance and leave\nin one place',
    'تحقق جغرافي · أرصدة دقيقة · إشعارات فورية':
        'Geofence checks · accurate balances · instant alerts',
    'الإصدار 1.0.0 · Maggadit Attendance': 'Version 1.0.0 · Maggadit Attendance',
    'م': 'M',
    'ع': 'A',
    'د': 'm',
  };

  static final List<(RegExp, String Function(Match))> _rules = [
    (
      RegExp(r'^(\d+) إشعار غير مقروء$'),
      (m) => '${m[1]} unread notifications',
    ),
    (RegExp(r'^(\d+) إشعار$'), (m) => '${m[1]} notifications'),
    (RegExp(r'^(\d+) يوم$'), (m) => '${m[1]} days'),
    (RegExp(r'^(\d+) يوم متبقٍ$'), (m) => '${m[1]} days left'),
    (RegExp(r'^(\d+) ساعة$'), (m) => '${m[1]} hours'),
    (RegExp(r'^(\d+) ساعة متاحة$'), (m) => '${m[1]} hours available'),
    (RegExp(r'^(\d+) دقيقة$'), (m) => '${m[1]} min'),
    (RegExp(r'^(\d+) متر$'), (m) => '${m[1]} m'),
    (RegExp(r'^(\d+) م$'), (m) => '${m[1]} m'),
    (RegExp(r'^(\d+) س$'), (m) => '${m[1]} h'),
    (RegExp(r'^تأخير (\d+) د$'), (m) => 'Late ${m[1]} min'),
    (RegExp(r'^بداية الدوام (.+)$'), (m) => 'Shift starts ${m[1]}'),
    (RegExp(r'^إجمالي العمل (.+)$'), (m) => 'Total worked ${m[1]}'),
    (RegExp(r'^عمل (.+)$'), (m) => 'Worked ${m[1]}'),
    (
      RegExp(r'^الرصيد السنوي (.+) يوم · المستخدم (.+)$'),
      (m) => 'Annual ${m[1]} days · used ${m[2]}',
    ),
    (RegExp(r'^رصيدك من (.+)$'), (m) => 'Your ${m[1]} balance'),
    (RegExp(r'^(.+) · مضلع$'), (m) => '${m[1]} · polygon'),
    (RegExp(r'^(.+) · (\d+)م$'), (m) => '${m[1]} · ${m[2]} m'),
    (
      RegExp(r'^(.+) قيد الانتظار · (.+) معتمدة$'),
      (m) => '${m[1]} pending · ${m[2]} approved',
    ),
    (RegExp(r'^الكل \((\d+)\)$'), (m) => 'All (${m[1]})'),
    (RegExp(r'^قيد الانتظار \((\d+)\)$'), (m) => 'Pending (${m[1]})'),
    (RegExp(r'^طلباتي \((\d+)\)$'), (m) => 'My requests (${m[1]})'),
    (RegExp(r'^حتى (\d+) دقيقة$'), (m) => 'Up to ${m[1]} min'),
    (RegExp(r'^(\d+) مرات شهرياً$'), (m) => '${m[1]}x per month'),
    (
      RegExp(r'^مدة الإذن: (\d+) دقيقة$'),
      (m) => 'Permit duration: ${m[1]} min',
    ),
    (RegExp(r'^ملاحظة الإدارة: (.+)$'), (m) => 'Admin note: ${m[1]}'),
    (
      RegExp(r'^الحد الأقصى لهذا النوع (\d+) دقيقة\.$'),
      (m) => 'This type is limited to ${m[1]} minutes.',
    ),
    (
      RegExp(r'^(\d+) يوم متبقٍ · (\d+) طلب قيد الانتظار$'),
      (m) => '${m[1]} days left · ${m[2]} pending requests',
    ),
    (
      RegExp(r'^(.+) → (.+) · (\d+) يوم$'),
      (m) => '${m[1]} → ${m[2]} · ${m[3]} days',
    ),
    (
      RegExp(
        r'^أنت خارج نطاق العمل بمسافة (\d+) متر\. اقترب من الموقع لتفعيل زر التسجيل\.$',
      ),
      (m) =>
          'You are ${m[1]} m outside the work geofence. Move closer to enable the punch button.',
    ),
    (
      RegExp(r'^دقة الموقع ضعيفة \((\d+) م\) والحد المسموح$'),
      (m) => 'GPS accuracy is poor (${m[1]} m) and the allowed limit is',
    ),
    (
      RegExp(r'^Maggadit Attendance · الإصدار (.+)$'),
      (m) => 'Maggadit Attendance · v${m[1]}',
    ),
    (
      RegExp(r'^الإصدار (.+) · Maggadit Attendance$'),
      (m) => 'Version ${m[1]} · Maggadit Attendance',
    ),
  ];
}

extension L10nContext on BuildContext {
  AppL10n get l10n {
    try {
      return Provider.of<LocaleController>(this, listen: false).l10n;
    } on ProviderNotFoundException {
      return AppL10n(Localizations.maybeLocaleOf(this)?.languageCode ?? 'ar');
    }
  }

  String tr(String arabic) => l10n.translate(arabic);

  bool get isEnglish => l10n.code == 'en';
}
