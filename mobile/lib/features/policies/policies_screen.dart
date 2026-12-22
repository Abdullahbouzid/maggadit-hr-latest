import 'package:flutter/material.dart';

import '../../core/theme/app_colors.dart';
import '../../core/widgets/m_card.dart';
import '../../core/widgets/m_header.dart';

/// Bilingual privacy policy. Arabic and English are both bundled so the screen
/// works offline and does not depend on the app-wide locale.
class PoliciesScreen extends StatefulWidget {
  const PoliciesScreen({super.key});

  @override
  State<PoliciesScreen> createState() => _PoliciesScreenState();
}

class _PoliciesScreenState extends State<PoliciesScreen> {
  bool _english = false;

  static const _sections = <_PolicySection>[
    _PolicySection(
      icon: Icons.privacy_tip_outlined,
      titleAr: 'سياسة الخصوصية',
      titleEn: 'Privacy policy',
      bodyAr:
          'يجمع تطبيق ماغاديت للحضور الحد الأدنى من البيانات اللازمة لتسجيل الحضور والانصراف وإدارة الإجازات. '
          'لا نبيع بياناتك ولا نشاركها مع أي طرف ثالث لأغراض تسويقية.',
      bodyEn:
          'Maggadit Attendance collects the minimum data needed to record check-in and check-out and to manage leave. '
          'We never sell your data or share it with third parties for marketing purposes.',
    ),
    _PolicySection(
      icon: Icons.my_location_rounded,
      titleAr: 'بيانات الموقع الجغرافي',
      titleEn: 'Location data',
      bodyAr:
          'يُستخدم موقعك الجغرافي فقط أثناء تسجيل الحضور أو الانصراف، ولحساب المسافة بينك وبين موقع العمل. '
          'لا يتم تتبع موقعك في الخلفية أو أثناء عدم استخدام التطبيق، ويُحفظ الإحداثي والمسافة ودقة القراءة مع سجل البصمة للمراجعة.',
      bodyEn:
          'Your location is used only while you check in or check out, and to calculate the distance to your work site. '
          'We do not track you in the background or outside the app. The coordinates, distance and GPS accuracy are stored with the punch record for auditing.',
    ),
    _PolicySection(
      icon: Icons.verified_user_outlined,
      titleAr: 'دقة البيانات ومكافحة التلاعب',
      titleEn: 'Data accuracy and anti-spoofing',
      bodyAr:
          'يعتمد النظام على توقيت الخادم كمصدر رسمي للوقت، ويتم التحقق من الموقع على الخادم لا على الهاتف. '
          'قد تُرفض المحاولات الواقعة خارج النطاق أو القادمة من موقع وهمي (Mock GPS) وتُسجَّل لمراجعة الإدارة.',
      bodyEn:
          'The server clock is the official time source and the geofence is validated on the server, not on the phone. '
          'Attempts outside the geofence or coming from a mock GPS provider may be rejected and logged for HR review.',
    ),
    _PolicySection(
      icon: Icons.lock_outline_rounded,
      titleAr: 'حماية البيانات والاحتفاظ بها',
      titleEn: 'Data protection and retention',
      bodyAr:
          'تُنقل البيانات عبر اتصال مشفّر (HTTPS)، ولا يرى الموظف إلا بياناته الشخصية. '
          'تُحفظ سجلات الحضور والإجازات للمدة التي تتطلبها لوائح العمل، وتُقيَّد عمليات الاطلاع الحساسة في سجل تدقيق.',
      bodyEn:
          'Data travels over HTTPS and each employee can only see their own records. '
          'Attendance and leave records are retained for the period required by labour regulations, and sensitive access is written to an audit log.',
    ),
    _PolicySection(
      icon: Icons.manage_accounts_outlined,
      titleAr: 'حقوقك',
      titleEn: 'Your rights',
      bodyAr:
          'يمكنك طلب نسخة من بياناتك أو تصحيحها أو حذفها بعد انتهاء العلاقة الوظيفية عبر إدارة الموارد البشرية. '
          'لأي استفسار تواصل معنا على البريد الرسمي للخصوصية.',
      bodyEn:
          'You may request a copy of your data, correct it, or have it deleted after your employment ends through the HR department. '
          'For any question, contact the official privacy mailbox.',
    ),
    _PolicySection(
      icon: Icons.phone_in_talk_outlined,
      titleAr: 'الدعم',
      titleEn: 'Support',
      bodyAr:
          'إذا واجهت مشكلة في تسجيل الحضور أو رفض صلاحية الموقع، راجع قسم المساعدة في التطبيق أو تواصل مع قسم الموارد البشرية.',
      bodyEn:
          'If you have trouble checking in or the location permission is denied, check the in-app help or contact your HR department.',
    ),
  ];

  @override
  Widget build(BuildContext context) {
    return Directionality(
      textDirection: _english ? TextDirection.ltr : TextDirection.rtl,
      child: Scaffold(
        body: ListView(
          padding: EdgeInsets.zero,
          children: [
            MHeader(
              title: _english ? 'Policies & privacy' : 'السياسات والخصوصية',
              subtitle: _english
                  ? 'How we handle your data'
                  : 'كيف نتعامل مع بياناتك',
              showBack: true,
            ),
            Padding(
              padding: const EdgeInsets.fromLTRB(16, 16, 16, 28),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  MCard(
                    child: Row(
                      children: [
                        Expanded(
                          child: Text(
                            _english ? 'العربية' : 'English',
                            style: const TextStyle(
                              fontSize: 13,
                              fontWeight: FontWeight.w700,
                              color: AppColors.ink700,
                            ),
                          ),
                        ),
                        Switch(
                          value: _english,
                          activeThumbColor: AppColors.brand600,
                          onChanged: (value) => setState(() => _english = value),
                        ),
                      ],
                    ),
                  ),
                  const SizedBox(height: 16),
                  for (final section in _sections) ...[
                    MCard(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Row(
                            children: [
                              Container(
                                width: 34,
                                height: 34,
                                decoration: BoxDecoration(
                                  color: AppColors.brand100,
                                  borderRadius: BorderRadius.circular(10),
                                ),
                                child: Icon(
                                  section.icon,
                                  size: 18,
                                  color: AppColors.brand600,
                                ),
                              ),
                              const SizedBox(width: 10),
                              Expanded(
                                child: Text(
                                  _english ? section.titleEn : section.titleAr,
                                  style: const TextStyle(
                                    fontSize: 14,
                                    fontWeight: FontWeight.w800,
                                    color: AppColors.ink900,
                                  ),
                                ),
                              ),
                            ],
                          ),
                          const SizedBox(height: 10),
                          Text(
                            _english ? section.bodyEn : section.bodyAr,
                            style: const TextStyle(
                              fontSize: 12.5,
                              height: 1.7,
                              color: AppColors.ink600,
                            ),
                          ),
                        ],
                      ),
                    ),
                    const SizedBox(height: 12),
                  ],
                  Center(
                    child: Text(
                      _english ? 'Last updated · 2026' : 'آخر تحديث · 2026',
                      style: const TextStyle(
                        fontSize: 10.5,
                        color: AppColors.ink400,
                      ),
                    ),
                  ),
                  const SizedBox(height: 8),
                  Center(
                    child: Text(
                      _english
                          ? 'Maggadit for Food Industries'
                          : 'ماغاديت للصناعات الغذائية',
                      style: const TextStyle(
                        fontSize: 10.5,
                        color: AppColors.ink400,
                      ),
                    ),
                  ),
                ],
              ),
            ),
          ],
        ),
      ),
    );
  }
}

class _PolicySection {
  const _PolicySection({
    required this.icon,
    required this.titleAr,
    required this.titleEn,
    required this.bodyAr,
    required this.bodyEn,
  });

  final IconData icon;
  final String titleAr;
  final String titleEn;
  final String bodyAr;
  final String bodyEn;
}
