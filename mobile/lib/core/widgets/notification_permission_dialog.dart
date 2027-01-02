import 'package:flutter/foundation.dart';
import 'package:flutter/material.dart';

import '../i18n/app_l10n.dart';
import '../notifications/push_service.dart';
import '../theme/app_colors.dart';

/// First-launch explanation + OS notification permission request.
///
/// Shown once per install (tracked in shared preferences). On Android 13+ and
/// iOS the OS dialog is triggered from [PushService.requestPermission]; if the
/// user declines, the app keeps working and in-app notifications still arrive.
Future<void> maybeAskNotificationPermission(
  BuildContext context,
  PushService push,
) async {
  if (kIsWeb) return;
  if (!await PushService.shouldAskPermission()) return;

  await PushService.markPermissionPrompted();
  if (!context.mounted) return;

  final enabled = await showDialog<bool>(
    context: context,
    barrierDismissible: true,
    builder: (dialogContext) => AlertDialog(
      backgroundColor: AppColors.white,
      surfaceTintColor: Colors.transparent,
      shape: RoundedRectangleBorder(
        borderRadius: BorderRadius.circular(24),
      ),
      contentPadding: const EdgeInsets.fromLTRB(24, 26, 24, 6),
      content: Column(
        mainAxisSize: MainAxisSize.min,
        children: [
          Container(
            width: 68,
            height: 68,
            decoration: const BoxDecoration(
              color: AppColors.brand100,
              shape: BoxShape.circle,
            ),
            child: const Icon(
              Icons.notifications_active_rounded,
              color: AppColors.brand600,
              size: 34,
            ),
          ),
          const SizedBox(height: 16),
          Text(
            dialogContext.tr('تفعيل الإشعارات'),
            textAlign: TextAlign.center,
            style: const TextStyle(
              fontSize: 18,
              fontWeight: FontWeight.w800,
              color: AppColors.ink900,
            ),
          ),
          const SizedBox(height: 8),
          Text(
            dialogContext.tr(
              'فعّل الإشعارات لتصلك تنبيهات الحضور والانصراف والإجازات والاعتمادات والإعلانات فوراً مع التنبيه الصوتي.',
            ),
            textAlign: TextAlign.center,
            style: const TextStyle(
              fontSize: 13.5,
              height: 1.6,
              color: AppColors.ink500,
            ),
          ),
        ],
      ),
      actionsAlignment: MainAxisAlignment.center,
      actionsPadding: const EdgeInsets.fromLTRB(20, 4, 20, 18),
      actions: [
        TextButton(
          onPressed: () => Navigator.of(dialogContext).pop(false),
          child: Text(
            dialogContext.tr('ليس الآن'),
            style: const TextStyle(
              color: AppColors.ink500,
              fontWeight: FontWeight.w700,
            ),
          ),
        ),
        FilledButton(
          style: FilledButton.styleFrom(
            backgroundColor: AppColors.brand600,
            foregroundColor: Colors.white,
            padding: const EdgeInsets.symmetric(horizontal: 22, vertical: 12),
            shape: RoundedRectangleBorder(
              borderRadius: BorderRadius.circular(14),
            ),
          ),
          onPressed: () => Navigator.of(dialogContext).pop(true),
          child: Text(
            dialogContext.tr('تفعيل الآن'),
            style: const TextStyle(fontWeight: FontWeight.w800),
          ),
        ),
      ],
    ),
  );

  if (!context.mounted || enabled != true) return;

  final messenger = ScaffoldMessenger.maybeOf(context);
  final granted = await push.requestPermission();

  messenger?.showSnackBar(
    SnackBar(
      content: Text(
        context.tr(
          granted
              ? 'تم تفعيل الإشعارات بنجاح.'
              : 'لم يتم منح إذن الإشعارات. يمكنك تفعيلها لاحقاً من إعدادات الهاتف.',
        ),
      ),
      backgroundColor: granted ? AppColors.success600 : AppColors.warning600,
    ),
  );
}
