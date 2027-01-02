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
  LocaleController({String code = 'ar'}) : _code = code {
    useLocale(code);
  }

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
      useLocale(_code);
      notifyListeners();
    }
  }

  Future<void> setLocale(String code) async {
    if (!supported.contains(code) || code == _code) return;
    _code = code;
    useLocale(code);
    notifyListeners();
    final prefs = await SharedPreferences.getInstance();
    await prefs.setString(storageKey, code);
  }

  Future<void> toggle() => setLocale(isArabic ? 'en' : 'ar');
}

AppL10n _active = const AppL10n('ar');

/// Current locale for helpers that run outside the widget tree.
AppL10n get activeL10n => _active;

void useLocale(String code) => _active = AppL10n(code);

/// Translate an Arabic source string for the active locale.
String tr(String input) => _active.translate(input);

class AppL10n {
  const AppL10n(this.code);

  final String code;

  bool get isArabic => code == 'ar';

  TextDirection get direction =>
      isArabic ? TextDirection.rtl : TextDirection.ltr;

  String translate(String input) {
    if (isArabic || input.isEmpty) return input;

    final direct = _lookup(input);
    if (direct != null) return direct;

    final normalized = _normalizeUnits(input);
    if (normalized != input) {
      final viaUnits = _lookup(normalized);
      if (viaUnits != null) return viaUnits;
    }

    // Interpolated labels keep their Arabic wording rather than a broken key.
    return _translateParts(input) ?? input;
  }

  String? _lookup(String value) {
    final exact = _en[value];
    if (exact != null) return exact;

    for (final rule in _rules) {
      final match = rule.$1.firstMatch(value);
      if (match != null) return rule.$2(match);
    }

    return null;
  }

  /// Summaries such as "عمل 8 س · تأخير 5 د" translate segment by segment.
  String? _translateParts(String value) {
    if (!value.contains(' · ')) return null;

    final parts = value.split(' · ');
    final translated = parts.map(translate).toList();

    return listEquals(translated, parts) ? null : translated.join(' · ');
  }

  /// Duration units glued to a number ("8 س", "30 د") become Latin units so the
  /// rules below can match summaries built from Arabic source strings.
  String _normalizeUnits(String input) {
    if (isArabic) return input;

    return input
        .replaceAllMapped(RegExp(r'([\d.]+) س(?![ا-ي])'), (m) => '${m[1]} h')
        .replaceAllMapped(RegExp(r'([\d.]+) د(?![ا-ي])'), (m) => '${m[1]} m')
        .replaceAllMapped(RegExp(r'([\d.]+) دقيقة'), (m) => '${m[1]} min')
        .replaceAllMapped(RegExp(r'([\d.]+) متر'), (m) => '${m[1]} m');
  }

  static const Map<String, String> _en = {
    'الرئيسية': 'Home',
    'الحضور': 'Attendance',
    'الإجازات': 'Leave',
    'الأذونات': 'Permits',
    'الإشعارات': 'Notifications',
    'تفعيل الإشعارات': 'Enable notifications',
    'تفعيل الآن': 'Enable now',
    'ليس الآن': 'Not now',
    'فعّل الإشعارات لتصلك تنبيهات الحضور والانصراف والإجازات والاعتمادات والإعلانات فوراً مع التنبيه الصوتي.':
        'Enable notifications to get instant check-in, leave, approval and announcement alerts with sound.',
    'تم تفعيل الإشعارات بنجاح.': 'Notifications enabled successfully.',
    'لم يتم منح إذن الإشعارات. يمكنك تفعيلها لاحقاً من إعدادات الهاتف.':
        'Notification permission was not granted. You can enable it later in phone settings.',
    'حسابي': 'Profile',
    'سجلي': 'My records',
    'ملفي': 'My profile',
    'لم تسجّل الانصراف': 'You did not punch out',
    'طلب تسجيل الانصراف قيد المراجعة': 'Check-out report under review',
    'أبلغت عن وقت انصرافك وسيُعتمد بعد مراجعة المسؤول.': 'You reported your exit time; it will be confirmed after the supervisor reviews it.',
    'تم رفض طلبك السابق. أعد إرسال وقت الانصراف الصحيح.': 'Your previous report was rejected. Resubmit the correct exit time.',
    'سجّل وقت مغادرتك الفعلي واذكر سبب عدم تسجيل الانصراف ليتم اعتماده من المسؤول.': 'Enter the time you actually left and why the punch was missed so a supervisor can approve it.',
    'تسجيل وقت الانصراف': 'Report check-out time',
    'إعادة إرسال وقت الانصراف': 'Resubmit check-out time',
    'وقت الانصراف الفعلي': 'Actual check-out time',
    'سبب عدم تسجيل الانصراف': 'Why the check-out was missed',
    'مثال: انتهى الدوام وانشغلت ولم أتمكن من تسجيل الانصراف.': 'e.g. the shift ended and I was busy and could not punch out.',
    'إرسال للمراجعة': 'Send for review',
    'جارٍ الإرسال…': 'Sending…',
    'اكتب سبباً واضحاً (5 أحرف على الأقل).': 'Write a clear reason (at least 5 characters).',
    'تم إرسال طلب تسجيل الانصراف للمراجعة.': 'The check-out report was sent for review.',
    'لا يوجد سجل حضور بدون انصراف مسجّل.': 'No attendance record without a check-out was found.',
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
    'المسافة عن المركز': 'Distance from centre',
    'اختر الموقع الذي تقف فيه الآن. لا يمكن البصم إلا من داخل نطاق الموقع المحدد.':
        "Pick the site you are standing at now. You can only punch inside that site's geofence.",
    'لا يوجد موقع عمل معتمد لهذا الحساب.':
        'No work site is assigned to this account.',
    'تم تسجيل الحضور بنجاح.': 'Checked in successfully.',
    'تم تسجيل الانصراف بنجاح.': 'Checked out successfully.',
    'تم إرسال طلب الإذن للموافقة.': 'Permit request sent for approval.',
    'تم تسجيل الإذن.': 'Permit recorded.',
    'استجابة غير صالحة من الخادم.': 'Invalid response from the server.',
    'تعذّر الاتصال بالخادم. تحقق من الشبكة ثم أعد المحاولة.':
        'Cannot reach the server. Check your connection and try again.',
    'بدون موقع': 'No site',
    'ملفي الشخصي': 'My profile',
    'إشعار': 'Notification',
    'لا توجد إشعارات في هذا التصنيف': 'No notifications in this filter',
    'جرّب تصنيفاً آخر أو اعرض الكل': 'Try another filter or show all',
    'لا توجد أذونات بعد. اطلب إذناً للتأخير أو الخروج المبكر.':
        'No permits yet. Request one for a late arrival or an early leave.',
    'لا توجد أذونات قيد الانتظار.': 'No pending permits.',
    'الإذن المعتمد يُحتسب ضمن ساعات العمل ويُرفع عنك التأخير أو الخروج المبكر المغطى بمدته.':
        'An approved permit counts as work time and clears the late arrival or early leave it covers.',
    'سيُعاد الرصيد إلى حسابك إذا كان الطلب معتمداً. هل تريد المتابعة؟':
        'The balance is returned if the request was approved. Continue?',
    'أي شحن أو خصم للرصيد يُسجَّل في سجل حركات مستقل مع الرصيد قبل وبعد، ولا يمكن تعديل الرصيد مباشرة.':
        'Every credit or debit is logged with the before and after balance; balances cannot be edited directly.',
    'حاضر': 'Present',
    'متأخر': 'Late',
    'غائب': 'Absent',
    'إجازة': 'On leave',
    'عطلة رسمية': 'Official holiday',
    'دوام غير مكتمل': 'Incomplete shift',
    'عمل إضافي': 'Overtime',
    'معتمد': 'Approved',
    'مرفوض': 'Rejected',
    'ملغي': 'Cancelled',
    'يوم': 'day',
    'دقيقة': 'minute',
    'اليوم': 'Today',
    'غداً': 'Tomorrow',
    'انتهت': 'Ended',
    'س': 'h',
    'أنت خارج النطاق': 'Outside geofence',
    'أنت داخل النطاق': 'Inside geofence',
    'أيام عمل': 'working days',
    'يوم عمل': 'working day',
    'أُرسل': 'Submitted',
    'المدير': 'Manager',
    'الموارد البشرية': 'HR',
    'إجازة بالساعات': 'Hourly leave',
    'إجازة نصف يوم': 'Half-day leave',
    'إرفاق مستند (اختياري)': 'Attach a document (optional)',
    'PDF أو صورة · حتى 5MB': 'PDF or image · up to 5MB',
    'اذكر سبب الإجازة.': 'Enter the leave reason.',
    'اضغط على × للإزالة': 'Tap × to remove',
    'الانصراف يتطلب الموقع': 'Check-out needs location',
    'الرصيد بعد الاعتماد': 'Balance after approval',
    'الرصيد غير كافٍ': 'Insufficient balance',
    'الرصيد كافٍ': 'Balance is sufficient',
    'الفترة المحددة لا تحتوي على أيام عمل.':
        'The selected period has no working days.',
    'الموقع الحالي': 'Current location',
    'الوردية': 'Shift',
    'بانتظار إشارة GPS': 'Waiting for GPS signal',
    'تاريخ الإجازة': 'Leave date',
    'تحديث الموقع': 'Refresh location',
    'تعذّر اختيار الملف. أعد المحاولة.': 'Could not pick the file. Try again.',
    'تم الانصراف اليوم': 'Checked out today',
    'تم التحقق من الجهاز · Mock Location: لا': 'Device verified · Mock Location: No',
    'تم رصد Mock Location — سيتم إبلاغ الإدارة':
        'Mock Location detected — management will be notified',
    'جارٍ التسجيل…': 'Saving…',
    'جارٍ تحديد موقعك': 'Locating you…',
    'حجم الملف أكبر من 5MB.': 'File is larger than 5MB.',
    'حدد عدد الساعات المطلوبة بدل الأيام الكاملة':
        'Pick the number of hours instead of full days',
    'سيتم التحقق من موقعك على الخادم قبل اعتماد السجل':
        'Your location is verified on the server before the record is saved',
    'سيُرسل الطلب إلى المدير المباشر ثم الموارد البشرية':
        'The request goes to your line manager, then HR',
    'طلبات الإجازات': 'Leave requests',
    'غير متاح': 'Unavailable',
    'لا توجد أنواع إجازات متاحة حالياً.': 'No leave types are available yet.',
    'لا توجد أيام عمل في الفترة': 'No working days in this period',
    'لا توجد طلبات في هذا التصنيف': 'No requests in this filter',
    'لا يخصم من الرصيد': 'Does not deduct balance',
    'لا يمكن تسجيل الحضور من موقعك الحالي':
        'Cannot check in from your current location',
    'نوع الملف غير مدعوم. المسموح: PDF أو صورة.':
        'Unsupported file type. Allowed: PDF or image.',
  };

  static final List<(RegExp, String Function(Match))> _rules = [
    (RegExp(r'^المسافة ([\d.]+) م · النطاق ([\d.]+) م$'), (m) => 'Distance ${m[1]} m · Radius ${m[2]} m'),
    (RegExp(r'^([\d.]+) د$'), (m) => '${m[1]} min'),
    (RegExp(r'^± ([\d.]+) م$'), (m) => '± ${m[1]} m'),
    (RegExp(r'^([\d.]+) يوم متبقٍ · (\d+) طلب قيد الانتظار$'), (m) => '${m[1]} days left · ${m[2]} pending requests'),
    (RegExp(r'^(\d+) طلبات هذا العام$'), (m) => '${m[1]} requests this year'),
    (RegExp(r'^الرصيد المتاح: ([\d.]+) يوم$'), (m) => 'Available balance: ${m[1]} days'),
    (RegExp(r'^([\d.]+) ساعة متاحة$'), (m) => '${m[1]} hours available'),
    (RegExp(r'^([\d.]+) ساعة$'), (m) => '${m[1]} hours'),
    (RegExp(r'^تخصم ([\d.]+) ساعات من الرصيد$'), (m) => 'Deducts ${m[1]} hours from the balance'),
    (RegExp(r'^أنت على بُعد ([\d.]+) متراً من (.+)\. اقترب ([\d.]+) متراً على الأقل لتصبح داخل النطاق المسموح \(([\d.]+) م\)\.$'), (m) => 'You are ${m[1]} m away from ${m[2]}. Move at least ${m[3]} m closer to be inside the allowed radius (${m[4]} m).'),
    (RegExp(r'^قيد الانتظار · (\d+)$'), (m) => 'Pending · ${m[1]}'),
    (RegExp(r'^تم الخصم من الرصيد · اعتماد (.+)$'), (m) => 'Deducted from balance · approved by ${m[1]}'),
    (RegExp(r'^سبب الرفض: (.+)$'), (m) => 'Rejection reason: ${m[1]}'),
    (RegExp(r'^عمل ([\d.]+) س$'), (m) => 'Worked ${m[1]} h'),
    (RegExp(r'^عمل ([\d.]+) س ([\d.]+) د$'), (m) => 'Worked ${m[1]} h ${m[2]} m'),
    (RegExp(r'^إضافي ([\d.]+) د$'), (m) => 'Overtime ${m[1]} min'),
    (RegExp(r'^إجمالي العمل ([\d.]+) س$'), (m) => 'Total worked ${m[1]} h'),
    (
      RegExp(r'^(\d+) إشعار غير مقروء$'),
      (m) => '${m[1]} unread notifications',
    ),
    (RegExp(r'^(\d+) إشعار$'), (m) => '${m[1]} notifications'),
    (RegExp(r'^([\d.]+) يوم$'), (m) => '${m[1]} days'),
    (RegExp(r'^(\d+) يوم متبقٍ$'), (m) => '${m[1]} days left'),
    (RegExp(r'^([\d.]+) ساعة$'), (m) => '${m[1]} hours'),
    (RegExp(r'^(\d+) ساعة متاحة$'), (m) => '${m[1]} hours available'),
    (RegExp(r'^(\d+) دقيقة$'), (m) => '${m[1]} min'),
    (RegExp(r'^(\d+) متر$'), (m) => '${m[1]} m'),
    (RegExp(r'^(\d+) م$'), (m) => '${m[1]} m'),
    (RegExp(r'^(\d+) س$'), (m) => '${m[1]} h'),
    (RegExp(r'^تأخير (\d+) د$'), (m) => 'Late ${m[1]} min'),
    (RegExp(r'^بداية الدوام ([^·]+)$'), (m) => 'Shift starts ${m[1]}'),
    (RegExp(r'^إجمالي العمل ([^·]+)$'), (m) => 'Total worked ${m[1]}'),
    (RegExp(r'^عمل ([^·]+)$'), (m) => 'Worked ${m[1]}'),
    (
      RegExp(r'^الرصيد السنوي (.+) يوم · المستخدم (.+)$'),
      (m) => 'Annual ${m[1]} days · used ${m[2]}',
    ),
    (RegExp(r'^رصيدك من (.+)$'), (m) => 'Your ${m[1]} balance'),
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
      RegExp(r'^(.+) → (.+) · ([\d.]+) يوم$'),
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
      RegExp(r'^دقة الموقع ضعيفة \(([\d.]+) م\) والحد المسموح$'),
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
    (RegExp(r'^المقروءة \((\d+)\)$'), (m) => 'Read (${m[1]})'),
    (RegExp(r'^غير المقروءة \((\d+)\)$'), (m) => 'Unread (${m[1]})'),
    (
      RegExp(r'^نطاق ([\d.]+) م · ([\d.]+) م عن المركز$'),
      (m) => 'Radius ${m[1]} m · ${m[2]} m from centre',
    ),
    (
      RegExp(r'^أنت خارج نطاق جميع مواقع العمل المسندة لك\. اقترب من الموقع لمسافة ([\d.]+) متر أو أقل\.$'),
      (m) =>
          'You are outside every work site assigned to you. Move within ${m[1]} m.',
    ),
    (
      RegExp(r'^([\d.]+) م\. أعد المحاولة في مكان مفتوح\.$'),
      (m) => '${m[1]} m. Retry in an open area.',
    ),
    (
      RegExp(r'^([\d.]+) م\. اخرج إلى مكان مفتوح وأعد المحاولة\.$'),
      (m) => '${m[1]} m. Move to an open area and retry.',
    ),
    (RegExp(r'^([\d.]+) م\.$'), (m) => '${m[1]} m.'),
    (RegExp(r'^([\d.]+) م$'), (m) => '${m[1]} m'),
    (RegExp(r'^([\d.]+) متر$'), (m) => '${m[1]} m'),
    (RegExp(r'^([\d.]+) متر أو أقل\.$'), (m) => '${m[1]} m or less.'),
    (RegExp(r'^حدث خطأ غير متوقع \((\d+)\)\.$'), (m) => 'Unexpected error (${m[1]}).'),
    (RegExp(r'^· تأخير (\d+) د$'), (m) => '· Late ${m[1]} min'),
    (RegExp(r'^· إضافي (\d+) د$'), (m) => '· Overtime ${m[1]} min'),
    (RegExp(r'^(.+) · (\d+)د$'), (m) => '${m[1]} · ${m[2]} min'),
    (
      RegExp(
        r'^دقة الموقع ضعيفة \(([\d.]+) م\) والحد المسموح ([\d.]+) م\. أعد المحاولة في مكان مفتوح\.$',
      ),
      (m) =>
          'GPS accuracy is poor (${m[1]} m) and the allowed limit is ${m[2]} m. Retry in an open area.',
    ),
    (
      RegExp(
        r'^دقة الموقع ضعيفة \(([\d.]+) م\) والحد المسموح ([\d.]+) م\. اخرج إلى مكان مفتوح وأعد المحاولة\.$',
      ),
      (m) =>
          'GPS accuracy is poor (${m[1]} m) and the allowed limit is ${m[2]} m. Move to an open area and retry.',
    ),
    (
      RegExp(
        r'^دقة GPS الحالية ([\d.]+) م وأعلى من الحد المسموح ([\d.]+) م\. اقترب من نافذة أو اخرج لمكان مفتوح قبل التسجيل\.$',
      ),
      (m) =>
          'Current GPS accuracy is ${m[1]} m, above the allowed ${m[2]} m. Move near a window or outdoors before checking in.',
    ),
    (RegExp(r'^(.+) / ([\d.]+) م$'), (m) => '${m[1]} / ${m[2]} m'),
    (RegExp(r'^([\d.]+) دقيقة$'), (m) => '${m[1]} min'),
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
