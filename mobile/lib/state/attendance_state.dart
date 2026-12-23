import 'package:flutter/foundation.dart';

import '../core/api/api_exception.dart';
import '../core/location/location_service.dart';
import '../core/utils/geo.dart';
import '../models/hr_models.dart';
import '../repositories/hr_repository.dart';

class AttendanceState extends ChangeNotifier {
  AttendanceState(this._repo, this._locationService);

  final HrRepository _repo;
  final LocationService _locationService;

  AttendanceToday? _today;
  List<AttendanceRecord> _history = const [];
  DeviceLocation? _deviceLocation;
  bool _loading = false;
  bool _busy = false;
  String? _error;
  int? _selectedLocationId;

  AttendanceToday? get today => _today;
  List<AttendanceRecord> get history => _history;
  DeviceLocation? get deviceLocation => _deviceLocation;
  bool get loading => _loading;
  bool get busy => _busy;
  String? get error => _error;

  /// Reading precision limit published by the server for the active site.
  double get maxAccuracyM => workLocation?.maxAccuracyM ?? 100;

  bool get accuracyPoor {
    final device = _deviceLocation;
    return device != null && device.accuracy > 0 && device.accuracy > maxAccuracyM;
  }

  int? get selectedLocationId => _selectedLocationId;

  /// The location the employee explicitly picked for this punch.
  void selectLocation(int? id) {
    if (_selectedLocationId == id) return;
    _selectedLocationId = id;
    notifyListeners();
  }

  /// Extra metres granted for the reported GPS accuracy on a centre circle.
  double get accuracySlack {
    final location = workLocation;
    final device = _deviceLocation;
    if (location == null || device == null || location.isPolygon) return 0;
    if (device.accuracy <= 0) return 0;
    return device.accuracy < location.accuracySlackM
        ? device.accuracy
        : location.accuracySlackM.toDouble();
  }

  /// The location used for the current punch attempt: the one recorded on
  /// today's record while checked in, otherwise the closest assigned location.
  WorkLocationInfo? get workLocation {
    final record = _today?.record;
    final locations = _today?.allowedLocations ?? const <WorkLocationInfo>[];
    if (locations.isEmpty) return _today?.workLocation;

    final selected = _selectedLocationId;
    if (selected != null) {
      for (final candidate in locations) {
        if (candidate.id == selected) return candidate;
      }
    }

    if (record?.checkIn != null) {
      final matched = _today?.workLocation;
      if (matched != null) return matched;
    }

    final device = _deviceLocation;
    if (device == null) {
      return locations.firstWhere(
        (item) => item.isPrimary,
        orElse: () => locations.first,
      );
    }

    var best = locations.first;
    var bestGap = double.infinity;
    for (final candidate in locations) {
      final gap = _gapTo(candidate, device.latitude, device.longitude);
      if (gap < bestGap) {
        best = candidate;
        bestGap = gap;
      }
    }

    return best;
  }

  List<WorkLocationInfo> get allowedLocations =>
      _today?.allowedLocations ?? const [];

  bool get isCheckedIn => _today?.isCheckedIn ?? false;
  bool get hasCheckedOutToday => _today?.record?.checkOut != null;

  double get distanceMeters {
    final location = workLocation;
    final device = _deviceLocation;
    if (location == null || device == null) return 0;
    return _gapTo(location, device.latitude, device.longitude);
  }

  bool get insideGeofence {
    final location = workLocation;
    final device = _deviceLocation;
    if (location == null || device == null) return false;

    if (location.isPolygon) {
      return pointInPolygon(
        lat: device.latitude,
        lng: device.longitude,
        polygon: location.acceptedPolygon,
      );
    }

    return distanceInMeters(
          fromLat: device.latitude,
          fromLng: device.longitude,
          toLat: location.latitude,
          toLng: location.longitude,
        ) <=
        location.radiusM + accuracySlack;
  }

  /// Whether the employee currently stands inside [location]'s geofence.
  bool isInsideLocation(WorkLocationInfo location) {
    final device = _deviceLocation;
    if (device == null) return false;

    if (location.isPolygon) {
      return pointInPolygon(
        lat: device.latitude,
        lng: device.longitude,
        polygon: location.acceptedPolygon,
      );
    }

    final slack = device.accuracy <= 0
        ? 0.0
        : (device.accuracy < location.accuracySlackM
              ? device.accuracy
              : location.accuracySlackM.toDouble());

    return distanceInMeters(
          fromLat: device.latitude,
          fromLng: device.longitude,
          toLat: location.latitude,
          toLng: location.longitude,
        ) <=
        location.radiusM + slack;
  }

  /// Distance (metres) between the employee and [location]'s centre.
  int distanceToLocation(WorkLocationInfo location) {
    final device = _deviceLocation;
    if (device == null) return 0;
    return distanceInMeters(
      fromLat: device.latitude,
      fromLng: device.longitude,
      toLat: location.latitude,
      toLng: location.longitude,
    ).round();
  }

  /// How far the employee is beyond the allowed area (0 when inside).
  int get outsideByMeters {
    final location = workLocation;
    final device = _deviceLocation;
    if (location == null || device == null) return 0;

    if (location.isPolygon) return distanceMeters.round();

    final distance = distanceInMeters(
      fromLat: device.latitude,
      fromLng: device.longitude,
      toLat: location.latitude,
      toLng: location.longitude,
    );
    return (distance - location.radiusM - accuracySlack)
        .clamp(0, 99999)
        .round();
  }

  double get distanceRatio {
    final location = workLocation;
    if (location == null) return 0;
    if (location.isPolygon) return insideGeofence ? 0.5 : 1;
    if (location.radiusM == 0) return 0;
    return distanceMeters / location.radiusM;
  }

  /// Distance to the geofence boundary: 0 while inside, metres outside.
  static double _gapTo(WorkLocationInfo location, double lat, double lng) {
    if (location.isPolygon) {
      return distanceToPolygonMeters(
        lat: lat,
        lng: lng,
        polygon: location.acceptedPolygon,
      );
    }

    final distance = distanceInMeters(
      fromLat: lat,
      fromLng: lng,
      toLat: location.latitude,
      toLng: location.longitude,
    );
    return distance <= location.radiusM ? 0 : distance - location.radiusM;
  }

  Future<void> refreshLocation() async {
    final location = workLocation;
    if (location == null) return;
    try {
      _deviceLocation = await _locationService.resolve(
        maxAccuracyM: location.maxAccuracyM,
      );
      _error = null;
    } on LocationException catch (e) {
      _deviceLocation = null;
      _error = e.message;
    }
    notifyListeners();
  }

  Future<void> load() async {
    _loading = true;
    _error = null;
    notifyListeners();
    try {
      _today = await _repo.attendanceToday();
      _history = await _repo.attendanceHistory();
      _loading = false;
      notifyListeners();
      await refreshLocation();
    } on ApiException catch (e) {
      _error = e.message;
      _loading = false;
      notifyListeners();
    }
  }

  Future<String> checkIn() => _punch(checkOut: false);

  Future<String> checkOut() => _punch(checkOut: true);

  Future<String> _punch({required bool checkOut}) async {
    final location = workLocation;
    if (location == null) {
      throw ApiException('لا يوجد موقع عمل معتمد لهذا الحساب.');
    }

    final blockedOutsideGeofence =
        !checkOut && !insideGeofence && allowedLocations.isNotEmpty;

    if (blockedOutsideGeofence) {
      throw ApiException(
        location.isPolygon
            ? 'أنت خارج النطاق المرسوم لموقع العمل. اقترب من حدود الموقع لتفعيل التسجيل.'
            : 'أنت خارج نطاق جميع مواقع العمل المسندة لك. اقترب من الموقع لمسافة '
                  '${location.radiusM} متر أو أقل.',
      );
    }

    _busy = true;
    notifyListeners();
    try {
      final device = await _locationService.resolve(
        maxAccuracyM: location.maxAccuracyM,
      );
      _deviceLocation = device;

      if (device.accuracy > 0 && device.accuracy > location.maxAccuracyM) {
        throw ApiException(
          'دقة الموقع ضعيفة (${device.accuracy.round()} م) والحد المسموح '
          '${location.maxAccuracyM.round()} م. أعد المحاولة في مكان مفتوح.',
        );
      }

      final record = checkOut
          ? await _repo.checkOut(
              latitude: device.latitude,
              longitude: device.longitude,
              accuracy: device.accuracy,
              isMock: device.isMock,
              workLocationId: location.id,
            )
          : await _repo.checkIn(
              latitude: device.latitude,
              longitude: device.longitude,
              accuracy: device.accuracy,
              isMock: device.isMock,
              workLocationId: location.id,
            );

      _today = AttendanceToday(
        record: record,
        isCheckedIn: record.checkIn != null && record.checkOut == null,
        workLocation: location,
        workLocations: _today?.workLocations ?? [location],
        serverTime: DateTime.now(),
        requiresGeofenceCheckout: _today?.requiresGeofenceCheckout ?? true,
      );
      _history = [record, ..._history.where((item) => item.id != record.id)];
      return checkOut ? 'تم تسجيل الانصراف بنجاح.' : 'تم تسجيل الحضور بنجاح.';
    } finally {
      _busy = false;
      notifyListeners();
    }
  }
}
