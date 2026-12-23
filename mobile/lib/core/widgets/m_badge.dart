import 'package:flutter/material.dart' hide Text;
import '../i18n/tr_text.dart';

import '../theme/app_colors.dart';

enum BadgeTone { success, warning, danger, info, neutral, brand }

class MBadge extends StatelessWidget {
  const MBadge(this.text, {super.key, this.tone = BadgeTone.neutral});

  final String text;
  final BadgeTone tone;

  @override
  Widget build(BuildContext context) {
    final (bg, fg) = switch (tone) {
      BadgeTone.success => (AppColors.success100, AppColors.success600),
      BadgeTone.warning => (AppColors.warning100, AppColors.warning600),
      BadgeTone.danger => (AppColors.danger100, AppColors.danger600),
      BadgeTone.info => (AppColors.info100, AppColors.info600),
      BadgeTone.brand => (AppColors.brand100, AppColors.brand600),
      BadgeTone.neutral => (AppColors.ink100, AppColors.ink600),
    };

    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 9, vertical: 4),
      decoration: BoxDecoration(
        color: bg,
        borderRadius: BorderRadius.circular(99),
      ),
      child: Row(
        mainAxisSize: MainAxisSize.min,
        children: [
          Container(
            width: 5,
            height: 5,
            decoration: BoxDecoration(color: fg, shape: BoxShape.circle),
          ),
          const SizedBox(width: 5),
          Text(
            text,
            style: TextStyle(
              fontSize: 11,
              fontWeight: FontWeight.w700,
              color: fg,
              height: 1.2,
            ),
          ),
        ],
      ),
    );
  }
}

BadgeTone attendanceTone(String status) => switch (status) {
  'present' => BadgeTone.success,
  'late' => BadgeTone.warning,
  'absent' => BadgeTone.danger,
  'leave' => BadgeTone.info,
  'overtime' => BadgeTone.brand,
  'half_day' => BadgeTone.info,
  'incomplete' => BadgeTone.warning,
  _ => BadgeTone.neutral,
};

BadgeTone leaveTone(String status) => switch (status) {
  'approved' => BadgeTone.success,
  'rejected' => BadgeTone.danger,
  'pending' => BadgeTone.warning,
  _ => BadgeTone.neutral,
};
