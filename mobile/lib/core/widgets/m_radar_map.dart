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
    this.polygon = const [],
    this.allowedPolygon = const [],
  });

  final bool inside;
  final double distanceRatio;
  final double height;

  /// Drawn geofence (`[lat, lng]` pairs). Empty for circular sites.
  final List<List<double>> polygon;

  /// Inner area the server accepts; drawn as a dashed accent shape.
  final List<List<double>> allowedPolygon;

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
            polygon: polygon,
            allowedPolygon: allowedPolygon,
          ),
          child: const SizedBox.expand(),
        ),
      ),
    );
  }
}

class _RadarPainter extends CustomPainter {
  _RadarPainter({
    required this.inside,
    required this.ratio,
    this.polygon = const [],
    this.allowedPolygon = const [],
  });

  final bool inside;
  final double ratio;
  final List<List<double>> polygon;
  final List<List<double>> allowedPolygon;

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

    if (polygon.length >= 3) {
      _paintPolygon(canvas, size, polygon, accent, filled: true);
      if (allowedPolygon.length >= 3) {
        _paintPolygon(canvas, size, allowedPolygon, accent, dashed: true);
      }
      _paintPin(canvas, size);
      return;
    }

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

  /// Projects lat/lng pairs into the widget box and draws the geofence shape.
  void _paintPolygon(
    Canvas canvas,
    Size size,
    List<List<double>> points,
    Color accent, {
    bool filled = false,
    bool dashed = false,
  }) {
    var minLat = points.first[0], maxLat = points.first[0];
    var minLng = points.first[1], maxLng = points.first[1];
    for (final point in points) {
      minLat = math.min(minLat, point[0]);
      maxLat = math.max(maxLat, point[0]);
      minLng = math.min(minLng, point[1]);
      maxLng = math.max(maxLng, point[1]);
    }

    final spanLat = math.max(maxLat - minLat, 1e-6);
    final spanLng = math.max(maxLng - minLng, 1e-6);
    final scale = math.min(size.width * 0.78 / spanLng, size.height * 0.78 / spanLat);
    final originX = (size.width - spanLng * scale) / 2;
    final originY = (size.height - spanLat * scale) / 2;

    final path = Path();
    for (var i = 0; i < points.length; i++) {
      final x = originX + (points[i][1] - minLng) * scale;
      final y = originY + (maxLat - points[i][0]) * scale;
      if (i == 0) {
        path.moveTo(x, y);
      } else {
        path.lineTo(x, y);
      }
    }
    path.close();

    canvas.drawPath(
      path,
      Paint()
        ..style = filled ? PaintingStyle.fill : PaintingStyle.stroke
        ..color = accent.withValues(alpha: filled ? 0.14 : 0.75)
        ..strokeWidth = filled ? 0 : 1.8,
    );

    if (dashed) {
      final outline = Paint()
        ..style = PaintingStyle.stroke
        ..strokeWidth = 1.4
        ..color = accent.withValues(alpha: 0.85);
      canvas.drawPath(_dashPath(path), outline);
    }
  }

  Path _dashPath(Path source) {
    const dash = 6.0, gap = 4.0;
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

  void _paintPin(Canvas canvas, Size size) {
    final center = Offset(size.width / 2, size.height / 2);
    canvas.drawCircle(center, 9, Paint()..color = AppColors.white);
    canvas.drawCircle(center, 6.5, Paint()..color = AppColors.brand700);
    canvas.drawCircle(center, 2.4, Paint()..color = AppColors.white);
  }

  @override
  bool shouldRepaint(covariant _RadarPainter oldDelegate) =>
      oldDelegate.inside != inside ||
      oldDelegate.ratio != ratio ||
      oldDelegate.polygon != polygon ||
      oldDelegate.allowedPolygon != allowedPolygon;
}
