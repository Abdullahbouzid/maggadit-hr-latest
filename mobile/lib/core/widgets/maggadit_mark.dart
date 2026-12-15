import 'dart:math' as math;

import 'package:flutter/material.dart';

import '../theme/app_colors.dart';

/// Vector version of the Maggadit diamond mark (no SVG dependency).
class MaggaditMark extends StatelessWidget {
  const MaggaditMark({
    super.key,
    this.size = 64,
    this.white = true,
    this.accent = AppColors.brand500,
  });

  final double size;
  final bool white;
  final Color accent;

  @override
  Widget build(BuildContext context) {
    return SizedBox(
      width: size,
      height: size,
      child: CustomPaint(
        painter: _MarkPainter(white: white, accent: accent),
      ),
    );
  }
}

class _MarkPainter extends CustomPainter {
  _MarkPainter({required this.white, required this.accent});

  final bool white;
  final Color accent;

  @override
  void paint(Canvas canvas, Size size) {
    final center = Offset(size.width / 2, size.height / 2);
    final side = size.width;
    canvas.save();
    canvas.translate(center.dx, center.dy);
    canvas.rotate(math.pi / 4);

    final stroke = Paint()
      ..style = PaintingStyle.stroke
      ..strokeWidth = side * 0.075
      ..strokeJoin = StrokeJoin.miter
      ..color = white ? Colors.white : AppColors.brand800;

    final outer = Rect.fromCenter(
      center: Offset.zero,
      width: side * 0.58,
      height: side * 0.58,
    );
    canvas.drawRect(outer, stroke);

    final inner = Rect.fromCenter(
      center: Offset.zero,
      width: side * 0.28,
      height: side * 0.28,
    );
    canvas.drawRect(inner, stroke);

    final accentPaint = Paint()..color = accent;
    final block = side * 0.085;
    final positions = [
      Offset(-side * 0.33, side * 0.30),
      Offset(-side * 0.18, side * 0.45),
      Offset(side * 0.30, -side * 0.30),
    ];
    for (final position in positions) {
      canvas.drawRect(
        Rect.fromCenter(center: position, width: block, height: block),
        accentPaint,
      );
    }

    canvas.drawRect(
      Rect.fromCenter(
        center: Offset.zero,
        width: side * 0.055,
        height: side * 0.055,
      ),
      white
          ? (Paint()..color = Colors.white)
          : (Paint()..color = AppColors.brand800),
    );

    canvas.restore();
  }

  @override
  bool shouldRepaint(covariant _MarkPainter oldDelegate) =>
      oldDelegate.white != white || oldDelegate.accent != accent;
}
