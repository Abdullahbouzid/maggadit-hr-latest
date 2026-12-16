import 'package:geolocator/geolocator.dart';

import '../../models/hr_models.dart';

class DeviceLocation {
  const DeviceLocation({
    required this.latitude,
    required this.longitude,
    required this.accuracy,
    this.isMock = false,
    this.source = 'gps',
  });

  final double latitude;
  final double longitude;
  final double accuracy;
  final bool isMock;
  final String source;

  bool get isDemo => source == 'demo';
}

class LocationException implements Exception {
  LocationException(this.message);

  final String message;

  @override
  String toString() => message;
}

class LocationService {
  /// Demo points sit ~25 m from the work location so the preview flow can be
  /// exercised without a GPS-capable device. The server still validates.
  DeviceLocation demoPoint(WorkLocationInfo location) => DeviceLocation(
    latitude: location.latitude + 0.00022,
    longitude: location.longitude + 0.00016,
    accuracy: 8,
    source: 'demo',
  );

  Future<DeviceLocation> resolve({
    required WorkLocationInfo location,
    required bool demoMode,
  }) async {
    if (demoMode) return demoPoint(location);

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

      final position = await Geolocator.getCurrentPosition(
        locationSettings: const LocationSettings(
          accuracy: LocationAccuracy.high,
          timeLimit: Duration(seconds: 20),
        ),
      );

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
}
