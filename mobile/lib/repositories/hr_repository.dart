import '../core/api/api_client.dart';
import '../models/hr_models.dart';

class LoginResult {
  const LoginResult({required this.token, required this.employee});

  final String token;
  final Employee employee;
}

class HrRepository {
  HrRepository(this._api);

  final ApiClient _api;

  ApiClient get client => _api;

  Future<LoginResult> login({
    required String employeeNumber,
    required String password,
    String? deviceName,
  }) async {
    final body = await _api.post(
      '/auth/login',
      body: {
        'employee_number': employeeNumber,
        'password': password,
        'device_name': deviceName ?? 'flutter-app',
      },
    );
    return LoginResult(
      token: body['token'] as String,
      employee: Employee.fromJson(body['employee'] as Map<String, dynamic>),
    );
  }

  Future<void> logout() => _api.post('/auth/logout');

  /// Registers the FCM/APNs token so the server can push notifications.
  /// Pass the token produced by firebase_messaging once it is wired up.
  Future<void> registerDeviceToken(
    String token, {
    String platform = 'android',
    String? deviceName,
    String? appVersion,
  }) =>
      _api.post(
        '/device-tokens',
        body: {
          'token': token,
          'platform': platform,
          if (deviceName != null) 'device_name': deviceName,
          if (appVersion != null) 'app_version': appVersion,
        },
      );

  Future<void> unregisterDeviceToken(String token) =>
      _api.delete('/device-tokens', body: {'token': token});

  Future<Employee> me() async {
    final body = await _api.get('/me');
    return Employee.fromJson(body['data'] as Map<String, dynamic>);
  }

  Future<DashboardSummary> dashboard() async {
    final body = await _api.get('/dashboard');
    return DashboardSummary.fromJson(body['data'] as Map<String, dynamic>);
  }

  Future<AttendanceToday> attendanceToday() async {
    final body = await _api.get('/attendance/today');
    return AttendanceToday.fromJson(body['data'] as Map<String, dynamic>);
  }

  Future<List<AttendanceRecord>> attendanceHistory({String? month}) async {
    final body = await _api.get(
      '/attendance',
      query: month == null ? null : {'month': month},
    );
    return (body['data'] as List<dynamic>)
        .whereType<Map<String, dynamic>>()
        .map(AttendanceRecord.fromJson)
        .toList();
  }

  Future<AttendanceRecord> checkIn({
    required double latitude,
    required double longitude,
    required double accuracy,
    required bool isMock,
    int? workLocationId,
  }) async {
    final body = await _api.post(
      '/attendance/check-in',
      body: {
        'latitude': latitude,
        'longitude': longitude,
        'accuracy': accuracy,
        'is_mock': isMock,
        if (workLocationId != null) 'work_location_id': workLocationId,
      },
    );
    return AttendanceRecord.fromJson(body['data'] as Map<String, dynamic>);
  }

  Future<AttendanceRecord> checkOut({
    required double latitude,
    required double longitude,
    required double accuracy,
    required bool isMock,
    int? workLocationId,
  }) async {
    final body = await _api.post(
      '/attendance/check-out',
      body: {
        'latitude': latitude,
        'longitude': longitude,
        'accuracy': accuracy,
        'is_mock': isMock,
        if (workLocationId != null) 'work_location_id': workLocationId,
      },
    );
    return AttendanceRecord.fromJson(body['data'] as Map<String, dynamic>);
  }

  /// Reports the exit time of a previous day whose check-out was forgotten.
  Future<void> submitMissedCheckout({
    required int recordId,
    required String checkOutTime,
    required String reason,
  }) =>
      _api.post(
        '/attendance/missed-checkout',
        body: {
          'record_id': recordId,
          'check_out_time': checkOutTime,
          'reason': reason,
        },
      );

  Future<List<LeaveBalance>> balances() async {
    final body = await _api.get('/leaves/balances');
    return (body['data'] as List<dynamic>)
        .whereType<Map<String, dynamic>>()
        .map(LeaveBalance.fromJson)
        .toList();
  }

  Future<List<LeaveTypeOption>> leaveTypes() async {
    final body = await _api.get('/leaves/types');
    return (body['data'] as List<dynamic>)
        .whereType<Map<String, dynamic>>()
        .map(LeaveTypeOption.fromJson)
        .toList();
  }

  Future<List<LeaveRequestItem>> leaves() async {
    final body = await _api.get('/leaves');
    return (body['data'] as List<dynamic>)
        .whereType<Map<String, dynamic>>()
        .map(LeaveRequestItem.fromJson)
        .toList();
  }

  Future<LeaveRequestItem> submitLeave({
    required int leaveTypeId,
    required String startDate,
    required String endDate,
    required String unit,
    String? reason,
    double? hours,
    List<int>? attachmentBytes,
    String? attachmentName,
  }) async {
    final fields = <String, dynamic>{
      'leave_type_id': leaveTypeId,
      'start_date': startDate,
      'end_date': endDate,
      'unit': unit,
      if (hours != null) 'hours': hours,
      if (reason != null && reason.isNotEmpty) 'reason': reason,
    };

    final body = attachmentBytes != null && attachmentName != null
        ? await _api.postMultipart(
            '/leaves',
            fields: fields.map((key, value) => MapEntry(key, '$value')),
            fileField: 'attachment',
            bytes: attachmentBytes,
            fileName: attachmentName,
          )
        : await _api.post('/leaves', body: fields);

    return LeaveRequestItem.fromJson(body['data'] as Map<String, dynamic>);
  }

  Future<void> cancelLeave(int id) => _api.post('/leaves/$id/cancel');

  Future<List<AttendancePermissionTypeOption>> permissionTypes() async {
    final body = await _api.get('/permissions/types');
    return (body['data'] as List<dynamic>)
        .whereType<Map<String, dynamic>>()
        .map(AttendancePermissionTypeOption.fromJson)
        .toList();
  }

  Future<List<AttendancePermissionItem>> permissions() async {
    final body = await _api.get('/permissions');
    return (body['data'] as List<dynamic>)
        .whereType<Map<String, dynamic>>()
        .map(AttendancePermissionItem.fromJson)
        .toList();
  }

  Future<AttendancePermissionItem> submitPermission({
    required int typeId,
    required String workDate,
    required String fromTime,
    required String toTime,
    String? reason,
  }) async {
    final body = await _api.post(
      '/permissions',
      body: {
        'attendance_permission_type_id': typeId,
        'work_date': workDate,
        'from_time': fromTime,
        'to_time': toTime,
        if (reason != null && reason.isNotEmpty) 'reason': reason,
      },
    );
    return AttendancePermissionItem.fromJson(body['data'] as Map<String, dynamic>);
  }

  Future<void> cancelPermission(int id) =>
      _api.post('/permissions/$id/cancel');

  Future<List<Holiday>> holidays() async {
    final body = await _api.get('/holidays');
    return (body['data'] as List<dynamic>)
        .whereType<Map<String, dynamic>>()
        .map(Holiday.fromJson)
        .toList();
  }

  Future<List<AppAnnouncement>> announcements() async {
    final body = await _api.get('/announcements');
    return (body['data'] as List<dynamic>)
        .whereType<Map<String, dynamic>>()
        .map(AppAnnouncement.fromJson)
        .toList();
  }

  Future<({List<AppNotification> items, int unread})> notifications() async {
    final body = await _api.get('/notifications');
    final items = (body['data'] as List<dynamic>)
        .whereType<Map<String, dynamic>>()
        .map(AppNotification.fromJson)
        .toList();
    final meta = body['meta'] as Map<String, dynamic>? ?? const {};
    return (items: items, unread: (meta['unread'] as num?)?.toInt() ?? 0);
  }

  Future<void> markAllNotificationsRead() =>
      _api.post('/notifications/read-all');
}
