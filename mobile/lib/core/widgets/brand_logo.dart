import 'package:flutter/material.dart';

/// The Maggadit diamond mark (white artwork on transparent) on a dark plate.
///
/// The mark is pure white, so it needs the charcoal surface behind it — the
/// plate keeps that colour instead of going transparent.
class BrandLogoPlate extends StatelessWidget {
  const BrandLogoPlate({super.key, this.size = 232});

  final double size;

  /// Charcoal sampled from the logo artwork itself.
  static const Color plateColor = Color(0xFF494C53);

  @override
  Widget build(BuildContext context) {
    return Container(
      width: size,
      height: size,
      decoration: BoxDecoration(
        color: plateColor,
        borderRadius: BorderRadius.circular(size * 0.22),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withValues(alpha: 0.38),
            blurRadius: size * 0.2,
            offset: Offset(0, size * 0.08),
          ),
        ],
      ),
      clipBehavior: Clip.antiAlias,
      padding: EdgeInsets.all(size * 0.16),
      child: Image.asset(
        'assets/branding/logo_mark_white.png',
        fit: BoxFit.contain,
        filterQuality: FilterQuality.high,
      ),
    );
  }
}
