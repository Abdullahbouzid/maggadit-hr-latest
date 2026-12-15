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
  bool _demoMode = kIsWeb;
  String? _error;

  AttendanceToday? get today => _today;
  List<AttendanceRecord> get history => _history;
  DeviceLocation? get deviceLocation => _deviceLocation;
  bool get loading => _loading;
  bool get busy => _busy;
  bool get demoMode => _demoMode;
  String? get error => _error;

  WorkLocationInfo? get workLocation => _today?.workLocation;
  bool get isCheckedIn => _today?.isCheckedIn ?? false;
  bool get hasCheckedOutToday => _today?.record?.checkOut != null;

  double get distanceMeters {
    final location = workLocation;
    final device = _deviceLocation;
    if (location == null || device == null) return 0;
    return distanceInMeters(
      fromLat: device.latitude,
      fromLng: device.longitude,
      toLat: location.latitude,
      toLng: location.longitude,
    );
  }

  bool get insideGeofence {
    final location = workLocation;
    if (location == null) return false;
    return distanceMeters <= location.radiusM;
  }

  double get distanceRatio {
    final location = workLocation;
    if (location == null || location.radiusM == 0) return 0;
    return distanceMeters / location.radiusM;
  }

  void setDemoMode(bool value) {
    if (_demoMode == value) return;
    _demoMode = value;
    notifyListeners();
    refreshLocation();
  }

  Future<void> refreshLocation() async {
    final location = workLocation;
    if (location == null) return;
    try {
      _deviceLocation = await _locationService.resolve(
        location: location,
        demoMode: _demoMode,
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

    _busy = true;
    notifyListeners();
    try {
      final device = await _locationService.resolve(
        location: location,
        demoMode: _demoMode,
      );
      _deviceLocation = device;

      final record = checkOut
          ? await _repo.checkOut(
              latitude: device.latitude,
              longitude: device.longitude,
              accuracy: device.accuracy,
              isMock: device.isMock,
            )
          : await _repo.checkIn(
              latitude: device.latitude,
              longitude: device.longitude,
              accuracy: device.accuracy,
              isMock: device.isMock,
            );

      _today = AttendanceToday(
        record: record,
        isCheckedIn: record.checkIn != null && record.checkOut == null,
        workLocation: location,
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
