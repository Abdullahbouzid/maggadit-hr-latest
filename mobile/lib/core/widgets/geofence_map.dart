import 'dart:math' as math;

import 'package:flutter/material.dart';

import '../i18n/app_l10n.dart';
import '../theme/app_colors.dart';

/// Centre-radius geofence map.
///
/// The circle is drawn to scale (metres → pixels) and the employee dot sits in
/// the real direction and distance from the site centre, so the picture matches
/// the numbers the server uses instead of being purely decorative.
class GeofenceMap extends StatelessWidget {
  const GeofenceMap({
    super.key,
    required this.radiusM,
    required this.distanceM,
    required this.bearingDeg,
    required this.accuracyM,
    required this.inside,
    this.hasFix = true,
    this.height = 208,
    this.borderRadius = const BorderRadius.all(Radius.circular(18)),
  });

  final int radiusM;
  final int distanceM;

  /// Degrees clockwise from north, from the site centre to the employee.
  final double bearingDeg;
  final double accuracyM;
  final bool inside;
  final bool hasFix;
  final double height;
  final BorderRadius borderRadius;

  @override
  Widget build(BuildContext context) {
    return ClipRRect(
      borderRadius: borderRadius,
      child: SizedBox(
        height: height,
        width: double.infinity,
        child: CustomPaint(
          painter: _GeofenceMapPainter(
            radiusM: radiusM,
            distanceM: distanceM,
            bearingDeg: bearingDeg,
            accuracyM: accuracyM,
            inside: inside,
            hasFix: hasFix,
          ),
        ),
      ),
    );
  }
}

class _GeofenceMapPainter extends CustomPainter {
  _GeofenceMapPainter({
    required this.radiusM,
    required this.distanceM,
    required this.bearingDeg,
    required this.accuracyM,
    required this.inside,
    required this.hasFix,
  });

  final int radiusM;
  final int distanceM;
  final double bearingDeg;
  final double accuracyM;
  final bool inside;
  final bool hasFix;

  static const _canvas = Color(0xFFEFEBE3);
  static const _block = Color(0xFFE4DFD4);
  static const _blockAlt = Color(0xFFDCD7CA);
  static const _park = Color(0xFFD9E6CF);
  static const _water = Color(0xFFCFE0EA);
  static const _road = Color(0xFFFBF9F4);
  static const _roadEdge = Color(0xFFE0DACC);

  @override
  void paint(Canvas canvas, Size size) {
    final center = Offset(size.width / 2, size.height / 2);
    final ring = math.min(size.width, size.height) * 0.30;

    _paintBasemap(canvas, size, center, ring);

    final accent = !hasFix
        ? AppColors.ink400
        : (inside ? AppColors.success500 : AppColors.danger500);

    _paintGeofence(canvas, center, ring, accent);

    if (!hasFix) {
      _paintPin(canvas, center);
      _paintNorth(canvas, size);
      _paintScale(canvas, size, ring);
      return;
    }

    final metresPerPixel = math.max(radiusM, 1) / ring;
    final clampedDistance =
        math.min(distanceM.toDouble(), ring * metresPerPixel * 1.45);
    final radians = (bearingDeg - 90) * math.pi / 180;
    final dot = Offset(
      center.dx + math.cos(radians) * (clampedDistance / metresPerPixel),
      center.dy + math.sin(radians) * (clampedDistance / metresPerPixel),
    );

    _paintConnector(canvas, center, dot, accent);
    _paintEmployee(canvas, dot, metresPerPixel, accent);
    _paintPin(canvas, center);
    _paintNorth(canvas, size);
    _paintScale(canvas, size, ring);
    _paintRadiusTag(canvas, center, ring, accent);
  }

  void _paintBasemap(Canvas canvas, Size size, Offset center, double ring) {
    canvas.drawRect(Offset.zero & size, Paint()..color = _canvas);

    // Blocks are laid out in a rotated grid so the map never looks like a
    // perfect checkerboard; the rotation is fixed (not tied to the bearing) so
    // the north arrow stays meaningful.
    canvas.save();
    canvas.translate(center.dx, center.dy);
    canvas.rotate(-0.28);

    final step = ring * 0.62;
    final extent = math.max(size.width, size.height);

    for (var row = -3; row <= 3; row++) {
      for (var col = -4; col <= 4; col++) {
        final left = col * step + (row.isOdd ? step * 0.08 : 0);
        final top = row * step;
        final width = step * (0.62 + (col.abs() % 3) * 0.05);
        final height = step * (0.58 + (row.abs() % 2) * 0.08);
        final rect = RRect.fromRectAndRadius(
          Rect.fromLTWH(left, top, width, height),
          Radius.circular(step * 0.09),
        );

        final palette = (row * 7 + col * 3) % 11;
        final color = palette == 3
            ? _park
            : (palette == 8 ? _water : (palette.isEven ? _block : _blockAlt));
        canvas.drawRRect(rect, Paint()..color = color);
      }
    }

    // Secondary streets between the blocks, then two arterial roads.
    final streetPaint = Paint()
      ..color = _road
      ..strokeWidth = math.max(3.0, ring * 0.07)
      ..strokeCap = StrokeCap.round;

    for (var row = -3; row <= 3; row++) {
      final y = row * step - step * 0.16;
      canvas.drawLine(Offset(-extent, y), Offset(extent, y), streetPaint);
    }
    for (var col = -4; col <= 4; col++) {
      final x = col * step - step * 0.16;
      canvas.drawLine(Offset(x, -extent), Offset(x, extent), streetPaint);
    }

    final roadWidth = math.max(8.0, ring * 0.24);
    final roadPaint = Paint()
      ..color = _road
      ..strokeWidth = roadWidth
      ..strokeCap = StrokeCap.round;
    final edgePaint = Paint()
      ..color = _roadEdge
      ..strokeWidth = roadWidth + 2.5
      ..strokeCap = StrokeCap.round;

    final arterial = Path()
      ..moveTo(-extent, -ring * 0.15)
      ..lineTo(extent, ring * 0.22);
    final cross = Path()
      ..moveTo(-ring * 0.32, -extent)
      ..lineTo(ring * 0.18, extent);

    canvas.drawPath(arterial, edgePaint);
    canvas.drawPath(cross, edgePaint);
    canvas.drawPath(arterial, roadPaint);
    canvas.drawPath(cross, roadPaint);

    // Lane markings on the main road.
    final dash = Paint()
      ..color = const Color(0xFFE6DFCB)
      ..strokeWidth = 1.2;
    for (var i = -6; i <= 6; i++) {
      final y = -ring * 0.15 + i * ring * 0.22;
      canvas.drawLine(Offset(-extent, y), Offset(extent, y + 2), dash);
    }

    canvas.restore();

    // Soft vignette keeps the ring readable over the basemap.
    canvas.drawRect(
      Offset.zero & size,
      Paint()
        ..shader = RadialGradient(
          colors: [
            Colors.white.withValues(alpha: 0.28),
            Colors.white.withValues(alpha: 0.0),
            Colors.black.withValues(alpha: 0.05),
          ],
          stops: const [0.0, 0.62, 1.0],
        ).createShader(Offset.zero & size),
    );
  }

  void _paintGeofence(Canvas canvas, Offset center, double ring, Color accent) {
    canvas.drawCircle(
      center,
      ring,
      Paint()..color = accent.withValues(alpha: 0.16),
    );

    canvas.drawCircle(
      center,
      ring,
      Paint()
        ..style = PaintingStyle.stroke
        ..strokeWidth = 2.2
        ..color = accent.withValues(alpha: 0.9),
    );

  }

  void _paintConnector(Canvas canvas, Offset center, Offset dot, Color accent) {
    final line = Path()
      ..moveTo(center.dx, center.dy)
      ..lineTo(dot.dx, dot.dy);

    canvas.drawPath(
      _dashed(line, dash: 4, gap: 4),
      Paint()
        ..style = PaintingStyle.stroke
        ..strokeWidth = 1.4
        ..color = accent.withValues(alpha: 0.75),
    );
  }

  void _paintEmployee(
    Canvas canvas,
    Offset dot,
    double metresPerPixel,
    Color accent,
  ) {
    if (accuracyM > 0) {
      final accuracyRadius = math.min(accuracyM / metresPerPixel, 70.0);
      canvas.drawCircle(
        dot,
        accuracyRadius,
        Paint()..color = accent.withValues(alpha: 0.10),
      );
      canvas.drawCircle(
        dot,
        accuracyRadius,
        Paint()
          ..style = PaintingStyle.stroke
          ..strokeWidth = 1
          ..color = accent.withValues(alpha: 0.4),
      );
    }

    canvas.drawCircle(dot, 10, Paint()..color = Colors.white);
    canvas.drawCircle(dot, 6.5, Paint()..color = accent);
    canvas.drawCircle(dot, 2.4, Paint()..color = Colors.white);
  }

  void _paintPin(Canvas canvas, Offset center) {
    final pin = Path()
      ..moveTo(center.dx, center.dy + 12)
      ..cubicTo(
        center.dx - 11,
        center.dy - 2,
        center.dx - 9,
        center.dy - 17,
        center.dx,
        center.dy - 17,
      )
      ..cubicTo(
        center.dx + 9,
        center.dy - 17,
        center.dx + 11,
        center.dy - 2,
        center.dx,
        center.dy + 12,
      )
      ..close();

    canvas.drawPath(
      pin,
      Paint()
        ..color = Colors.black.withValues(alpha: 0.16)
        ..maskFilter = const MaskFilter.blur(BlurStyle.normal, 3),
    );
    canvas.drawPath(pin, Paint()..color = AppColors.brand700);
    canvas.drawCircle(
      Offset(center.dx, center.dy - 5),
      3.4,
      Paint()..color = Colors.white,
    );
  }

  void _paintRadiusTag(Canvas canvas, Offset center, double ring, Color accent) {
    final text = TextPainter(
      text: TextSpan(
        text: tr('${_formatMeters(radiusM)} م'),
        style: TextStyle(
          fontSize: 10,
          fontWeight: FontWeight.w700,
          color: accent,
        ),
      ),
      textDirection: activeL10n.direction,
    )..layout();

    final origin = Offset(
      center.dx + ring + 9,
      center.dy - text.height / 2,
    );
    final box = RRect.fromRectAndRadius(
      Rect.fromLTWH(
        origin.dx - 6,
        origin.dy - 2,
        text.width + 12,
        text.height + 4,
      ),
      const Radius.circular(6),
    );

    canvas.drawRRect(
      box,
      Paint()..color = Colors.white.withValues(alpha: 0.92),
    );
    text.paint(canvas, origin);
  }

  void _paintNorth(Canvas canvas, Size size) {
    final anchor = Offset(size.width - 20, 20);
    final arrow = Path()
      ..moveTo(anchor.dx, anchor.dy - 9)
      ..lineTo(anchor.dx - 4.5, anchor.dy + 6)
      ..lineTo(anchor.dx, anchor.dy + 2.5)
      ..lineTo(anchor.dx + 4.5, anchor.dy + 6)
      ..close();

    canvas.drawCircle(
      anchor,
      12,
      Paint()..color = Colors.white.withValues(alpha: 0.85),
    );
    canvas.drawPath(arrow, Paint()..color = AppColors.brand700);
    final label = TextPainter(
      text: const TextSpan(
        text: 'N',
        style: TextStyle(
          fontSize: 7,
          fontWeight: FontWeight.w700,
          color: AppColors.brand700,
        ),
      ),
      textDirection: TextDirection.ltr,
    )..layout();
    label.paint(canvas, Offset(anchor.dx - label.width / 2, anchor.dy + 6));
  }

  void _paintScale(Canvas canvas, Size size, double ring) {
    final metresPerPixel = math.max(radiusM, 1) / ring;
    const targetWidth = 54.0;
    final metres = _niceStep(targetWidth * metresPerPixel);
    final width = metres / metresPerPixel;

    final start = Offset(14, size.height - 26);
    final end = Offset(start.dx + width, start.dy);

    canvas.drawLine(
      start,
      end,
      Paint()
        ..color = Colors.black.withValues(alpha: 0.45)
        ..strokeWidth = 1.6,
    );
    canvas.drawLine(
      start.translate(0, -3),
      start.translate(0, 3),
      Paint()
        ..color = Colors.black.withValues(alpha: 0.45)
        ..strokeWidth = 1.6,
    );
    canvas.drawLine(
      end.translate(0, -3),
      end.translate(0, 3),
      Paint()
        ..color = Colors.black.withValues(alpha: 0.45)
        ..strokeWidth = 1.6,
    );

    final label = TextPainter(
      text: TextSpan(
        text: tr('${_formatMeters(metres)} م'),
        style: const TextStyle(
          fontSize: 8.5,
          fontWeight: FontWeight.w600,
          color: Color(0xFF5C5764),
        ),
      ),
      textDirection: activeL10n.direction,
    )..layout();
    label.paint(canvas, start.translate(0, 5));
  }

  String _formatMeters(num value) {
    if (value >= 1000) {
      final km = value / 1000;
      return km == km.roundToDouble() ? '${km.round()}' : km.toStringAsFixed(1);
    }
    return value.round().toString();
  }

  double _niceStep(double metres) {
    const steps = [5, 10, 20, 25, 50, 100, 200, 250, 500, 1000, 2000];
    for (final step in steps) {
      if (step >= metres) return step.toDouble();
    }
    return steps.last.toDouble();
  }

  Path _dashed(Path source, {required double dash, required double gap}) {
    final result = Path();
    for (final metric in source.computeMetrics()) {
      var distance = 0.0;
      while (distance < metric.length) {
        final next = math.min(distance + dash, metric.length);
        result.addPath(metric.extractPath(distance, next), Offset.zero);
        distance = next + gap;
      }
    }
    return result;
  }

  @override
  bool shouldRepaint(covariant _GeofenceMapPainter old) =>
      old.radiusM != radiusM ||
      old.distanceM != distanceM ||
      old.bearingDeg != bearingDeg ||
      old.accuracyM != accuracyM ||
      old.inside != inside ||
      old.hasFix != hasFix;
}
