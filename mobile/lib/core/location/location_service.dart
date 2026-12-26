import 'dart:async';
import 'dart:math' as math;

import 'package:geolocator/geolocator.dart';

class DeviceLocation {
  const DeviceLocation({
    required this.latitude,
    required this.longitude,
    required this.accuracy,
    this.isMock = false,
  });

  final double latitude;
  final double longitude;
  final double accuracy;
  final bool isMock;
}

class LocationException implements Exception {
  LocationException(this.message, {this.accuracy});

  final String message;
  final double? accuracy;

  @override
  String toString() => message;
}

class LocationService {
  LocationService({DeviceLocation? fixedLocation})
    : _fixedLocation = fixedLocation;

  /// Pins the reading for tests and for the web demo build.
  final DeviceLocation? _fixedLocation;

  /// Web demo builds pass `--dart-define=PREVIEW_GEOFIX=lat,lng` so reviewers can
  /// see the in-range flow without granting browser geolocation. Empty by default.
  static const _previewFix = String.fromEnvironment('PREVIEW_GEOFIX');

  /// How long the phone keeps collecting readings before settling for the best one.
  static const _settleWindow = Duration(seconds: 12);

  /// A reading at or below this precision ends the sampling early.
  static const _goodEnoughM = 8.0;

  /// Real GPS readings only. The server re-validates the coordinates, so the
  /// phone never fabricates or offsets a position.
  Future<DeviceLocation> resolve({double maxAccuracyM = 100}) async {
    final preview = _previewLocation();
    if (preview != null) return preview;

    try {
      final serviceEnabled = await Geolocator.isLocationServiceEnabled();
      if (!serviceEnabled) {
        throw LocationException('خدمة الموقع (GPS) غير مفعّلة على جهازك.');
      }

      var permission = await Geolocator.checkPermission();
      if (permission == LocationPermission.denied) {
        permission = await Geolocator.requestPermission();
      }
      if (permission == LocationPermission.denied ||
          permission == LocationPermission.deniedForever) {
        throw LocationException(
          'تم رفض صلاحية الموقع. لا يمكن تسجيل الحضور بدونها.',
        );
      }

      final position = await _bestReading(maxAccuracyM);

      return DeviceLocation(
        latitude: position.latitude,
        longitude: position.longitude,
        accuracy: position.accuracy,
        isMock: position.isMocked,
      );
    } on LocationException {
      rethrow;
    } catch (_) {
      throw LocationException(
        'تعذّر تحديد موقعك الحالي. تأكد من تشغيل GPS وأعد المحاولة.',
      );
    }
  }

  DeviceLocation? _previewLocation() {
    if (_fixedLocation != null) return _fixedLocation;

    final parts = _previewFix.split(',');
    if (parts.length != 2) return null;

    final lat = double.tryParse(parts[0].trim());
    final lng = double.tryParse(parts[1].trim());
    if (lat == null || lng == null) return null;

    return DeviceLocation(latitude: lat, longitude: lng, accuracy: 12);
  }

  /// Collects a short burst of readings and keeps the most precise one.
  ///
  /// A single fix can be tens of metres off right after the GPS wakes up; two
  /// or three samples usually settle to a much better accuracy, which matters
  /// for the small centre circles (50–200 m).
  Future<Position> _bestReading(double maxAccuracyM) async {
    final best = await _collectBest(maxAccuracyM);

    if (best == null) {
      throw LocationException(
        'تعذّر قراءة موقعك. تأكد من تشغيل GPS وأعد المحاولة.',
      );
    }

    if (best.accuracy > maxAccuracyM) {
      throw LocationException(
        'دقة الموقع ضعيفة (${best.accuracy.round()} م) والحد المسموح '
        '${maxAccuracyM.round()} م. اخرج إلى مكان مفتوح وأعد المحاولة.',
        accuracy: best.accuracy,
      );
    }

    return best;
  }

  Future<Position?> _collectBest(double maxAccuracyM) async {
    final target = math.min(math.max(maxAccuracyM, 4), _goodEnoughM);
    final completer = Completer<Position?>();
    Position? best;
    StreamSubscription<Position>? subscription;
    Timer? timer;

    void settle() {
      if (completer.isCompleted) return;
      timer?.cancel();
      subscription?.cancel();
      completer.complete(best);
    }

    timer = Timer(_settleWindow, settle);

    try {
      subscription = Geolocator.getPositionStream(
        locationSettings: const LocationSettings(
          accuracy: LocationAccuracy.bestForNavigation,
          distanceFilter: 0,
        ),
      ).listen(
        (position) {
          if (position.accuracy <= 0) return;
          if (best == null || position.accuracy < best!.accuracy) {
            best = position;
          }
          if (position.accuracy <= target) settle();
        },
        onError: (_) => settle(),
        cancelOnError: true,
      );
    } catch (_) {
      settle();
    }

    final streamed = await completer.future;
    if (streamed != null) return streamed;

    // Platforms that never emit a stream event still answer a one-shot request.
    try {
      return await Geolocator.getCurrentPosition(
        locationSettings: const LocationSettings(
          accuracy: LocationAccuracy.bestForNavigation,
          timeLimit: Duration(seconds: 25),
        ),
      );
    } catch (_) {
      return null;
    }
  }
}
