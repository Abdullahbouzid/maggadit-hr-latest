import 'package:flutter/material.dart';

/// The original Maggadit lockup (diamond mark + wordmark + Arabic/English
/// company name) presented on the charcoal plate it was designed on.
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
      child: Image.asset(
        'assets/branding/logo_full.png',
        fit: BoxFit.cover,
        filterQuality: FilterQuality.high,
      ),
    );
  }
}
