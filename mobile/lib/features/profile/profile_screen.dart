import 'package:flutter/material.dart' hide Text;
import 'package:provider/provider.dart';

import '../../core/i18n/tr_text.dart';

import '../../core/theme/app_colors.dart';
import '../../core/widgets/brand_logo.dart';
import '../../core/widgets/m_card.dart';
import '../../core/i18n/app_l10n.dart';
import '../../core/widgets/m_header.dart';
import '../../state/auth_state.dart';
import '../holidays/holidays_screen.dart';
import '../notifications/notifications_screen.dart';
import '../policies/policies_screen.dart';

class ProfileScreen extends StatelessWidget {
  const ProfileScreen({super.key});

  @override
  Widget build(BuildContext context) {
    final auth = context.watch<AuthState>();
    final employee = auth.employee;
    final workLocation = employee?.workLocation;

    return Scaffold(
      body: ListView(
        padding: EdgeInsets.zero,
        children: [
          MHeader(
            title: 'الملف الشخصي',
            subtitle: employee?.jobPosition ?? 'بيانات الموظف',
            child: Row(
              children: [
                MAvatar(
                  text: employee?.initial ?? 'م',
                  size: 54,
                  color: Colors.white24,
                  textColor: Colors.white,
                ),
                const SizedBox(width: 12),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        employee?.name ?? '—',
                        style: const TextStyle(
                          fontSize: 16,
                          fontWeight: FontWeight.w800,
                          color: Colors.white,
                        ),
                      ),
                      const SizedBox(height: 3),
                      Text(
                        '${employee?.employeeNumber ?? ''} · ${employee?.department ?? ''}',
                        style: const TextStyle(
                          fontSize: 11,
                          color: Colors.white54,
                        ),
                      ),
                    ],
                  ),
                ),
              ],
            ),
          ),
          Padding(
            padding: const EdgeInsets.fromLTRB(16, 16, 16, 28),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                const MSectionHeader(title: 'بيانات الدوام'),
                MCard(
                  child: Column(
                    children: [
                      MKeyValue(
                        label: 'موقع العمل',
                        value: employee?.workLocation?.name ?? '—',
                      ),
                      MKeyValue(
                        label: 'ساعات العمل اليومية',
                        value: '${employee?.dailyHours ?? 8} ساعة',
                      ),
                      MKeyValue(
                        label: 'بداية الدوام',
                        value: employee?.scheduleStart?.substring(0, 5) ?? '—',
                      ),
                      MKeyValue(
                        label: 'نهاية الدوام',
                        value: employee?.scheduleEnd?.substring(0, 5) ?? '—',
                      ),
                      MKeyValue(
                        label: 'نطاق الموقع',
                        value: workLocation == null
                            ? '—'
                            : '${workLocation.radiusM} م',
                      ),
                    ],
                  ),
                ),
                const SizedBox(height: 16),
                const MSectionHeader(title: 'بيانات التواصل'),
                MCard(
                  child: Column(
                    children: [
                      MKeyValue(
                        label: 'البريد الإلكتروني',
                        value: employee?.email ?? '—',
                      ),
                      MKeyValue(
                        label: 'رقم الهاتف',
                        value: employee?.phone ?? '—',
                      ),
                    ],
                  ),
                ),
                const SizedBox(height: 16),
                const MSectionHeader(title: 'الإعدادات'),
                MCard(
                  padding: EdgeInsets.zero,
                  child: Column(
                    children: [
                      _MenuRow(
                        icon: Icons.beach_access_outlined,
                        label: 'العطلات الرسمية',
                        onTap: () => Navigator.of(context).push(
                          MaterialPageRoute(
                            builder: (_) => const HolidaysScreen(),
                          ),
                        ),
                      ),
                      const Divider(height: 1),
                      _MenuRow(
                        icon: Icons.notifications_none_rounded,
                        label: 'الإشعارات',
                        onTap: () => Navigator.of(context).push(
                          MaterialPageRoute(
                            builder: (_) => const NotificationsScreen(),
                          ),
                        ),
                      ),
                      const Divider(height: 1),
                      _MenuRow(
                        icon: Icons.language_rounded,
                        label: 'اللغة',
                        trailing: context.isEnglish ? 'English' : 'العربية',
                        onTap: () => _pickLanguage(context),
                      ),
                      const Divider(height: 1),
                      _MenuRow(
                        icon: Icons.shield_outlined,
                        label: 'السياسات والخصوصية',
                        trailing: 'AR / EN',
                        onTap: () => Navigator.of(context).push(
                          MaterialPageRoute(
                            builder: (_) => const PoliciesScreen(),
                          ),
                        ),
                      ),
                    ],
                  ),
                ),
                const SizedBox(height: 18),
                OutlinedButton.icon(
                  onPressed: () => auth.logout(),
                  style: OutlinedButton.styleFrom(
                    minimumSize: const Size.fromHeight(48),
                    foregroundColor: AppColors.danger600,
                    side: const BorderSide(color: AppColors.danger100),
                    backgroundColor: AppColors.danger100.withValues(
                      alpha: 0.35,
                    ),
                  ),
                  icon: const Icon(Icons.logout_rounded, size: 18),
                  label: const Text(
                    'تسجيل الخروج',
                    style: TextStyle(fontWeight: FontWeight.w700),
                  ),
                ),
                const SizedBox(height: 18),
                const Center(child: BrandLogoPlate(size: 96)),
                const SizedBox(height: 10),
                const Center(
                  child: Text(
                    'Maggadit Attendance · الإصدار 1.0.0',
                    style: TextStyle(fontSize: 10, color: AppColors.ink400),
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

Future<void> _pickLanguage(BuildContext context) async {
  final controller = context.read<LocaleController>();

  final picked = await showModalBottomSheet<String>(
    context: context,
    backgroundColor: Colors.white,
    shape: const RoundedRectangleBorder(
      borderRadius: BorderRadius.vertical(top: Radius.circular(20)),
    ),
    builder: (sheetContext) => SafeArea(
      top: false,
      child: Column(
        mainAxisSize: MainAxisSize.min,
        children: [
          const SizedBox(height: 10),
          Container(
            width: 40,
            height: 4,
            decoration: BoxDecoration(
              color: AppColors.ink200,
              borderRadius: BorderRadius.circular(99),
            ),
          ),
          const SizedBox(height: 14),
          Text(
            sheetContext.tr('اللغة'),
            style: const TextStyle(fontSize: 14, fontWeight: FontWeight.w800),
          ),
          const SizedBox(height: 8),
          for (final option in const [
            (code: 'ar', label: 'العربية', hint: 'Arabic'),
            (code: 'en', label: 'English', hint: 'الإنجليزية'),
          ])
            ListTile(
              leading: Icon(
                controller.code == option.code
                    ? Icons.radio_button_checked_rounded
                    : Icons.radio_button_unchecked_rounded,
                color: controller.code == option.code
                    ? AppColors.brand600
                    : AppColors.ink300,
                size: 20,
              ),
              title: Text(
                option.label,
                style: const TextStyle(
                  fontSize: 13,
                  fontWeight: FontWeight.w700,
                ),
              ),
              subtitle: Text(
                sheetContext.tr(option.hint),
                style: const TextStyle(fontSize: 10.5),
              ),
              onTap: () => Navigator.of(sheetContext).pop(option.code),
            ),
          const SizedBox(height: 8),
        ],
      ),
    ),
  );

  if (picked != null) await controller.setLocale(picked);
}

class _MenuRow extends StatelessWidget {
  const _MenuRow({
    required this.icon,
    required this.label,
    required this.onTap,
    this.trailing,
  });

  final IconData icon;
  final String label;
  final VoidCallback onTap;
  final String? trailing;

  @override
  Widget build(BuildContext context) {
    return InkWell(
      onTap: onTap,
      child: Padding(
        padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 13),
        child: Row(
          children: [
            Icon(icon, size: 18, color: AppColors.brand600),
            const SizedBox(width: 10),
            Expanded(
              child: Text(
                label,
                style: const TextStyle(
                  fontSize: 12.5,
                  fontWeight: FontWeight.w600,
                ),
              ),
            ),
            if (trailing != null)
              Text(
                trailing!,
                style: const TextStyle(fontSize: 11, color: AppColors.ink400),
              ),
            const SizedBox(width: 4),
            const Icon(
              Icons.chevron_left_rounded,
              size: 17,
              color: AppColors.ink300,
            ),
          ],
        ),
      ),
    );
  }
}
