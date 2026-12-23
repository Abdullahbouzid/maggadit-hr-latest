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
  /// Web demo builds pass `--dart-define=PREVIEW_GEOFIX=lat,lng` so reviewers can
  /// see the in-range flow without granting browser geolocation. Empty by default.
  static const _previewFix = String.fromEnvironment('PREVIEW_GEOFIX');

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
    final parts = _previewFix.split(',');
    if (parts.length != 2) return null;

    final lat = double.tryParse(parts[0].trim());
    final lng = double.tryParse(parts[1].trim());
    if (lat == null || lng == null) return null;

    return DeviceLocation(latitude: lat, longitude: lng, accuracy: 12);
  }

  /// Takes up to three readings and keeps the most precise one. A reading worse
  /// than [maxAccuracyM] is rejected instead of being sent as a vague position.
  Future<Position> _bestReading(double maxAccuracyM) async {
    Position? best;

    for (var attempt = 0; attempt < 3; attempt++) {
      final position = await Geolocator.getCurrentPosition(
        locationSettings: const LocationSettings(
          accuracy: LocationAccuracy.best,
          timeLimit: Duration(seconds: 25),
        ),
      );

      if (best == null || position.accuracy < best.accuracy) {
        best = position;
      }

      if (best.accuracy > 0 && best.accuracy <= maxAccuracyM) {
        return best;
      }
    }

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
}
