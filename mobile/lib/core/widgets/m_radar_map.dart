import 'dart:math' as math;

import 'package:flutter/material.dart';

import '../theme/app_colors.dart';

/// Stylised geofence radar. The production build swaps this for a real map
/// plugin, but the geometry (radius ring, pin, distance) matches server data.
class MRadarMap extends StatelessWidget {
  const MRadarMap({
    super.key,
    required this.inside,
    required this.distanceRatio,
    this.height = 190,
  });

  final bool inside;
  final double distanceRatio;
  final double height;

  @override
  Widget build(BuildContext context) {
    return ClipRRect(
      borderRadius: BorderRadius.circular(16),
      child: Container(
        height: height,
        color: const Color(0xFFF1EEF6),
        child: CustomPaint(
          painter: _RadarPainter(
            inside: inside,
            ratio: distanceRatio.clamp(0.05, 1.6).toDouble(),
          ),
          child: const SizedBox.expand(),
        ),
      ),
    );
  }
}

class _RadarPainter extends CustomPainter {
  _RadarPainter({required this.inside, required this.ratio});

  final bool inside;
  final double ratio;

  @override
  void paint(Canvas canvas, Size size) {
    final center = Offset(size.width / 2, size.height / 2);
    final maxRadius = math.min(size.width, size.height) * 0.44;

    // street grid
    final grid = Paint()
      ..color = const Color(0xFFDCD6E7)
      ..strokeWidth = 1;
    for (var i = -4; i <= 4; i++) {
      final y = center.dy + i * (maxRadius / 3.2);
      final x = center.dx + i * (maxRadius / 3.2);
      canvas.drawLine(Offset(0, y), Offset(size.width, y), grid);
      canvas.drawLine(Offset(x, 0), Offset(x, size.height), grid);
    }

    final accent = inside ? AppColors.success500 : AppColors.danger500;

    // geofence ring
    final fill = Paint()..color = accent.withValues(alpha: 0.10);
    canvas.drawCircle(center, maxRadius, fill);
    final ring = Paint()
      ..style = PaintingStyle.stroke
      ..strokeWidth = 1.6
      ..color = accent.withValues(alpha: 0.55);
    canvas.drawCircle(center, maxRadius, ring);

    final innerRing = Paint()
      ..style = PaintingStyle.stroke
      ..strokeWidth = 1
      ..color = accent.withValues(alpha: 0.18);
    canvas.drawCircle(center, maxRadius * 0.62, innerRing);
    canvas.drawCircle(center, maxRadius * 0.3, innerRing);

    // soft glow around the work location
    final glow = Paint()
      ..shader = RadialGradient(
        colors: [accent.withValues(alpha: 0.20), accent.withValues(alpha: 0.0)],
        stops: const [0.0, 1.0],
      ).createShader(Rect.fromCircle(center: center, radius: maxRadius * 0.55));
    canvas.drawCircle(center, maxRadius * 0.55, glow);

    // employee dot
    final angle = -math.pi / 3.4;
    final distance = maxRadius * ratio;
    final dot = Offset(
      center.dx + math.cos(angle) * distance,
      center.dy + math.sin(angle) * distance,
    );
    canvas.drawLine(
      center,
      dot,
      Paint()
        ..color = accent.withValues(alpha: 0.45)
        ..strokeWidth = 1.4,
    );
    canvas.drawCircle(dot, 12, Paint()..color = accent.withValues(alpha: 0.16));
    canvas.drawCircle(dot, 6, Paint()..color = accent);
    canvas.drawCircle(dot, 2.2, Paint()..color = Colors.white);

    // work location pin
    final pin = Paint()..color = AppColors.brand700;
    canvas.drawCircle(center, 9, Paint()..color = AppColors.white);
    canvas.drawCircle(center, 6.5, pin);
    canvas.drawCircle(center, 2.4, Paint()..color = AppColors.white);
  }

  @override
  bool shouldRepaint(covariant _RadarPainter oldDelegate) =>
      oldDelegate.inside != inside || oldDelegate.ratio != ratio;
}
