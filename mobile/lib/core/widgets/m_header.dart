import 'package:flutter/material.dart';

import '../theme/app_colors.dart';

/// Dark gradient header used on every screen (matches the mobile mockup).
class MHeader extends StatelessWidget {
  const MHeader({
    super.key,
    this.title,
    this.subtitle,
    this.trailing,
    this.showBack = false,
    this.child,
    this.padding = const EdgeInsets.fromLTRB(18, 14, 18, 18),
  });

  final String? title;
  final String? subtitle;
  final Widget? trailing;
  final bool showBack;
  final Widget? child;
  final EdgeInsetsGeometry padding;

  @override
  Widget build(BuildContext context) {
    return Container(
      width: double.infinity,
      decoration: const BoxDecoration(
        gradient: AppColors.headerGradient,
        borderRadius: BorderRadius.only(
          bottomLeft: Radius.circular(26),
          bottomRight: Radius.circular(26),
        ),
      ),
      child: SafeArea(
        bottom: false,
        child: Padding(
          padding: padding,
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              if (title != null || showBack)
                Row(
                  children: [
                    if (showBack)
                      Padding(
                        padding: const EdgeInsets.only(left: 8),
                        child: GestureDetector(
                          onTap: () => Navigator.of(context).maybePop(),
                          child: const Icon(
                            Icons.arrow_forward_ios_rounded,
                            size: 16,
                            color: Colors.white70,
                          ),
                        ),
                      ),
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          if (title != null)
                            Text(
                              title!,
                              style: const TextStyle(
                                fontSize: 19,
                                fontWeight: FontWeight.w800,
                                color: Colors.white,
                              ),
                            ),
                          if (subtitle != null)
                            Padding(
                              padding: const EdgeInsets.only(top: 2),
                              child: Text(
                                subtitle!,
                                style: const TextStyle(
                                  fontSize: 11.5,
                                  color: Colors.white54,
                                ),
                              ),
                            ),
                        ],
                      ),
                    ),
                    if (trailing != null) trailing!,
                  ],
                ),
              if (child != null) ...[const SizedBox(height: 12), child!],
            ],
          ),
        ),
      ),
    );
  }
}

class MIconButton extends StatelessWidget {
  const MIconButton({
    super.key,
    required this.icon,
    this.onTap,
    this.dot = false,
    this.tone,
  });

  final IconData icon;
  final VoidCallback? onTap;
  final bool dot;
  final Color? tone;

  @override
  Widget build(BuildContext context) {
    return GestureDetector(
      onTap: onTap,
      child: Container(
        width: 38,
        height: 38,
        decoration: BoxDecoration(
          color: Colors.white.withValues(alpha: 0.12),
          borderRadius: BorderRadius.circular(11),
          border: Border.all(color: Colors.white.withValues(alpha: 0.14)),
        ),
        child: Stack(
          alignment: Alignment.center,
          children: [
            Icon(icon, size: 18, color: tone ?? Colors.white),
            if (dot)
              Positioned(
                top: 8,
                right: 9,
                child: Container(
                  width: 7,
                  height: 7,
                  decoration: BoxDecoration(
                    color: AppColors.warning500,
                    shape: BoxShape.circle,
                    border: Border.all(color: AppColors.brand900, width: 1.4),
                  ),
                ),
              ),
          ],
        ),
      ),
    );
  }
}

class MAvatar extends StatelessWidget {
  const MAvatar({
    super.key,
    required this.text,
    this.size = 42,
    this.color = AppColors.brand100,
    this.textColor = AppColors.brand700,
  });

  final String text;
  final double size;
  final Color color;
  final Color textColor;

  @override
  Widget build(BuildContext context) {
    return Container(
      width: size,
      height: size,
      alignment: Alignment.center,
      decoration: BoxDecoration(
        color: color,
        borderRadius: BorderRadius.circular(size * 0.32),
      ),
      child: Text(
        text,
        style: TextStyle(
          fontSize: size * 0.38,
          fontWeight: FontWeight.w800,
          color: textColor,
        ),
      ),
    );
  }
}
