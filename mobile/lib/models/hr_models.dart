DateTime? _parseDate(dynamic value) {
  if (value == null) return null;
  return DateTime.tryParse(value.toString())?.toLocal();
}

double _toDouble(dynamic value, [double fallback = 0]) {
  if (value is num) return value.toDouble();
  return double.tryParse('${value ?? ''}') ?? fallback;
}

int _toInt(dynamic value, [int fallback = 0]) {
  if (value is num) return value.toInt();
  return int.tryParse('${value ?? ''}') ?? fallback;
}

class WorkLocationInfo {
  const WorkLocationInfo({
    required this.id,
    required this.name,
    required this.latitude,
    required this.longitude,
    required this.radiusM,
    this.isPrimary = false,
    this.maxAccuracyM = 100,
    this.accuracySlackM = 25,
    this.city,
    this.address,
  });

  final int id;
  final String name;
  final double latitude;
  final double longitude;
  final int radiusM;
  final bool isPrimary;
  final String? city;
  final String? address;

  String get subtitle => [
    if (city != null && city!.isNotEmpty) city!,
    if (address != null && address!.isNotEmpty) address!,
  ].join('، ');

  /// Highest GPS accuracy (metres) the server accepts for this site.
  final double maxAccuracyM;

  /// Extra metres the server adds to the circle for GPS accuracy, so a 2–4 m
  /// centre stays usable.
  final int accuracySlackM;

  factory WorkLocationInfo.fromJson(Map<String, dynamic> json) =>
      WorkLocationInfo(
        id: _toInt(json['id']),
        name: json['name'] as String? ?? '',
        latitude: _toDouble(json['latitude']),
        longitude: _toDouble(json['longitude']),
        radiusM: _toInt(json['radius_m'], 100),
        isPrimary: json['is_primary'] == true,
        maxAccuracyM: _toDouble(json['max_accuracy_m'], 100),
        accuracySlackM: _toInt(json['accuracy_slack_m'], 25),
        city: json['city'] as String?,
        address: json['address'] as String?,
      );

  Map<String, dynamic> toJson() => {
    'id': id,
    'name': name,
    'latitude': latitude,
    'longitude': longitude,
    'radius_m': radiusM,
    'is_primary': isPrimary,
    'max_accuracy_m': maxAccuracyM,
    'accuracy_slack_m': accuracySlackM,
    'city': city,
    'address': address,
  };
}

class Employee {
  const Employee({
    required this.id,
    required this.employeeNumber,
    required this.name,
    this.email,
    this.phone,
    this.department,
    this.jobPosition,
    this.workLocation,
    this.dailyHours = 8,
    this.scheduleStart,
    this.scheduleEnd,
  });

  final int id;
  final String employeeNumber;
  final String name;
  final String? email;
  final String? phone;
  final String? department;
  final String? jobPosition;
  final WorkLocationInfo? workLocation;
  final double dailyHours;
  final String? scheduleStart;
  final String? scheduleEnd;

  String get firstName => name.split(' ').first;
  String get initial => name.isEmpty ? 'م' : name.substring(0, 1);

  factory Employee.fromJson(Map<String, dynamic> json) {
    final schedule = json['schedule'];
    return Employee(
      id: _toInt(json['id']),
      employeeNumber: json['employee_number'] as String? ?? '',
      name: json['name'] as String? ?? '',
      email: json['email'] as String?,
      phone: json['phone'] as String?,
      department: json['department'] as String?,
      jobPosition: json['job_position'] as String?,
      workLocation: json['work_location'] is Map<String, dynamic>
          ? WorkLocationInfo.fromJson(
              json['work_location'] as Map<String, dynamic>,
            )
          : null,
      dailyHours: _toDouble(json['daily_hours'], 8),
      scheduleStart: schedule is Map
          ? schedule['start_time']?.toString()
          : null,
      scheduleEnd: schedule is Map ? schedule['end_time']?.toString() : null,
    );
  }

  Map<String, dynamic> toJson() => {
    'id': id,
    'employee_number': employeeNumber,
    'name': name,
    'email': email,
    'phone': phone,
    'department': department,
    'job_position': jobPosition,
    'work_location': workLocation?.toJson(),
    'daily_hours': dailyHours,
    'schedule': scheduleStart == null && scheduleEnd == null
        ? null
        : {'start_time': scheduleStart, 'end_time': scheduleEnd},
  };
}

class AttendanceRecord {
  const AttendanceRecord({
    required this.id,
    required this.workDate,
    this.checkIn,
    this.checkOut,
    this.checkInDistanceM,
    this.checkOutDistanceM,
    this.workedMinutes = 0,
    this.lateMinutes = 0,
    this.overtimeMinutes = 0,
    this.earlyLeaveMinutes = 0,
    this.permissionMinutes = 0,
    this.permissionJustifiedMinutes = 0,
    this.status = 'present',
    this.statusLabel = 'حاضر',
    this.isManual = false,
    this.notes,
  });

  final int id;
  final DateTime workDate;
  final DateTime? checkIn;
  final DateTime? checkOut;
  final int? checkInDistanceM;
  final int? checkOutDistanceM;
  final int workedMinutes;
  final int lateMinutes;
  final int overtimeMinutes;
  final int earlyLeaveMinutes;
  final int permissionMinutes;
  final int permissionJustifiedMinutes;
  final String status;
  final String statusLabel;
  final bool isManual;
  final String? notes;

  bool get isOpen => checkIn != null && checkOut == null;

  factory AttendanceRecord.fromJson(Map<String, dynamic> json) =>
      AttendanceRecord(
        id: _toInt(json['id']),
        workDate: _parseDate(json['work_date']) ?? DateTime.now(),
        checkIn: _parseDate(json['check_in_at']),
        checkOut: _parseDate(json['check_out_at']),
        checkInDistanceM: json['check_in_distance_m'] == null
            ? null
            : _toInt(json['check_in_distance_m']),
        checkOutDistanceM: json['check_out_distance_m'] == null
            ? null
            : _toInt(json['check_out_distance_m']),
        workedMinutes: _toInt(json['worked_minutes']),
        lateMinutes: _toInt(json['late_minutes']),
        overtimeMinutes: _toInt(json['overtime_minutes']),
        earlyLeaveMinutes: _toInt(json['early_leave_minutes']),
        permissionMinutes: _toInt(json['permission_minutes']),
        permissionJustifiedMinutes: _toInt(json['permission_justified_minutes']),
        status: json['status'] as String? ?? 'present',
        statusLabel: json['status_label'] as String? ?? 'حاضر',
        isManual: json['is_manual'] == true,
        notes: json['notes'] as String?,
      );
}

class TodaySchedule {
  const TodaySchedule({
    this.startTime = '',
    this.endTime = '',
    this.graceMinutes = 0,
    this.breakMinutes = 0,
    this.dailyMinutes = 480,
    this.isWorkingDay = true,
    this.canCheckIn = true,
    this.lateAfter,
  });

  final String startTime;
  final String endTime;
  final int graceMinutes;
  final int breakMinutes;
  final int dailyMinutes;
  final bool isWorkingDay;
  final bool canCheckIn;

  /// Time after which a check-in counts as late (schedule start + grace).
  final String? lateAfter;

  String get shiftLabel =>
      startTime.isEmpty || endTime.isEmpty ? '—' : '$startTime – $endTime';

  /// Minutes late for [time] against the schedule, 0 inside the grace period.
  int lateMinutesAt(DateTime time) {
    if (startTime.isEmpty) return 0;
    final parts = startTime.split(':');
    if (parts.length < 2) return 0;
    final start = DateTime(
      time.year,
      time.month,
      time.day,
      int.tryParse(parts[0]) ?? 0,
      int.tryParse(parts[1]) ?? 0,
    ).add(Duration(minutes: graceMinutes));
    final diff = time.difference(start).inMinutes;
    return diff > 0 ? diff : 0;
  }

  factory TodaySchedule.fromJson(Map<String, dynamic> json) => TodaySchedule(
    startTime: json['start_time'] as String? ?? '',
    endTime: json['end_time'] as String? ?? '',
    graceMinutes: _toInt(json['grace_minutes']),
    breakMinutes: _toInt(json['break_minutes']),
    dailyMinutes: _toInt(json['daily_minutes'], 480),
    isWorkingDay: json['is_working_day'] != false,
    canCheckIn: json['can_check_in'] != false,
    lateAfter: json['late_after'] as String?,
  );
}

class AttendanceToday {
  const AttendanceToday({
    this.record,
    this.isCheckedIn = false,
    this.workLocation,
    this.workLocations = const [],
    this.serverTime,
    this.requiresGeofenceCheckout = true,
    this.todayPermissions = const [],
    this.pendingMissedCheckout,
    this.schedule,
  });

  final AttendanceRecord? record;
  final bool isCheckedIn;
  final WorkLocationInfo? workLocation;

  /// Every location the employee may punch from (primary first).
  final List<WorkLocationInfo> workLocations;
  final DateTime? serverTime;
  final bool requiresGeofenceCheckout;

  /// Approved permits that apply to today.
  final List<TodayPermission> todayPermissions;

  /// A previous working day left without a check-out (forgotten punch).
  final MissedCheckoutInfo? pendingMissedCheckout;

  /// The resolved shift rule for today (shift support, flexible hours…).
  final TodaySchedule? schedule;

  List<WorkLocationInfo> get allowedLocations => workLocations.isNotEmpty
      ? workLocations
      : [if (workLocation != null) workLocation!];

  factory AttendanceToday.fromJson(Map<String, dynamic> json) {
    final record = json['record'];
    final location = json['work_location'];
    final locations = json['work_locations'];

    return AttendanceToday(
      record: record is Map<String, dynamic>
          ? AttendanceRecord.fromJson(record)
          : null,
      isCheckedIn: json['is_checked_in'] == true,
      workLocation: location is Map<String, dynamic>
          ? WorkLocationInfo.fromJson(location)
          : null,
      workLocations: locations is List
          ? locations
                .whereType<Map<String, dynamic>>()
                .map(WorkLocationInfo.fromJson)
                .toList(growable: false)
          : const [],
      serverTime: _parseDate(json['server_time']),
      requiresGeofenceCheckout: json['requires_geofence_checkout'] != false,
      todayPermissions: json['today_permissions'] is List
          ? (json['today_permissions'] as List)
                .whereType<Map<String, dynamic>>()
                .map(TodayPermission.fromJson)
                .toList(growable: false)
          : const [],
      pendingMissedCheckout: json['pending_missed_checkout'] is Map<String, dynamic>
          ? MissedCheckoutInfo.fromJson(
              json['pending_missed_checkout'] as Map<String, dynamic>,
            )
          : null,
      schedule: json['schedule'] is Map<String, dynamic>
          ? TodaySchedule.fromJson(json['schedule'] as Map<String, dynamic>)
          : null,
    );
  }
}

class MissedCheckoutClaimInfo {
  const MissedCheckoutClaimInfo({
    required this.status,
    this.id,
    this.statusLabel,
    this.claimedCheckOutAt,
    this.reason,
    this.decisionNote,
    this.decidedAt,
  });

  final int? id;
  final String status;
  final String? statusLabel;
  final DateTime? claimedCheckOutAt;
  final String? reason;
  final String? decisionNote;
  final DateTime? decidedAt;

  bool get isPending => status == 'pending';
  bool get isRejected => status == 'rejected';

  factory MissedCheckoutClaimInfo.fromJson(Map<String, dynamic> json) =>
      MissedCheckoutClaimInfo(
        id: json['id'] == null ? null : _toInt(json['id']),
        status: json['status'] as String? ?? 'pending',
        statusLabel: json['status_label'] as String?,
        claimedCheckOutAt: _parseDate(json['claimed_check_out_at']),
        reason: json['reason'] as String?,
        decisionNote: json['decision_note'] as String?,
        decidedAt: _parseDate(json['decided_at']),
      );
}

/// A previous-day attendance record left open (no check-out punch).
class MissedCheckoutInfo {
  const MissedCheckoutInfo({
    required this.recordId,
    required this.workDate,
    this.checkInAt,
    this.scheduledEndAt,
    this.request,
  });

  final int recordId;
  final DateTime workDate;
  final DateTime? checkInAt;
  final DateTime? scheduledEndAt;
  final MissedCheckoutClaimInfo? request;

  /// True while the employee still has to report (or resubmit) the exit time.
  bool get needsClaim => request == null || request!.isRejected;

  /// Suggested check-out time: the scheduled end, otherwise check-in + 8 hours.
  DateTime get suggestedCheckOut {
    final end = scheduledEndAt;
    if (end != null) return end;
    final checkIn = checkInAt;
    if (checkIn != null) return checkIn.add(const Duration(hours: 8));
    return DateTime(workDate.year, workDate.month, workDate.day, 16, 0);
  }

  factory MissedCheckoutInfo.fromJson(Map<String, dynamic> json) =>
      MissedCheckoutInfo(
        recordId: _toInt(json['record_id']),
        workDate:
            _parseDate(json['work_date']) ??
            DateTime.parse('${json['work_date']}'),
        checkInAt: _parseDate(json['check_in_at']),
        scheduledEndAt: _parseDate(json['scheduled_end_at']),
        request: json['request'] is Map<String, dynamic>
            ? MissedCheckoutClaimInfo.fromJson(
                json['request'] as Map<String, dynamic>,
              )
            : null,
      );
}

class TodayPermission {
  const TodayPermission({
    required this.id,
    required this.type,
    required this.fromTime,
    required this.toTime,
    required this.minutes,
  });

  final int id;
  final String type;
  final String fromTime;
  final String toTime;
  final int minutes;

  String get window => '$fromTime - $toTime';

  factory TodayPermission.fromJson(Map<String, dynamic> json) =>
      TodayPermission(
        id: _toInt(json['id']),
        type: json['type'] as String? ?? '',
        fromTime: json['from_time'] as String? ?? '',
        toTime: json['to_time'] as String? ?? '',
        minutes: _toInt(json['minutes']),
      );
}

class AttendancePermissionTypeOption {
  const AttendancePermissionTypeOption({
    required this.id,
    required this.name,
    this.code = '',
    this.category = 'other',
    this.requiresApproval = true,
    this.requiresDocument = false,
    this.maxMinutesPerRequest,
    this.maxPerMonth,
  });

  final int id;
  final String name;
  final String code;
  final String category;
  final bool requiresApproval;
  final bool requiresDocument;
  final int? maxMinutesPerRequest;
  final int? maxPerMonth;

  factory AttendancePermissionTypeOption.fromJson(Map<String, dynamic> json) =>
      AttendancePermissionTypeOption(
        id: _toInt(json['id']),
        name: json['name_ar'] as String? ?? '',
        code: json['code'] as String? ?? '',
        category: json['category'] as String? ?? 'other',
        requiresApproval: json['requires_approval'] != false,
        requiresDocument: json['requires_document'] == true,
        maxMinutesPerRequest: json['max_minutes_per_request'] == null
            ? null
            : _toInt(json['max_minutes_per_request']),
        maxPerMonth: json['max_per_month'] == null
            ? null
            : _toInt(json['max_per_month']),
      );
}

class AttendancePermissionItem {
  const AttendancePermissionItem({
    required this.id,
    required this.type,
    required this.workDate,
    required this.fromTime,
    required this.toTime,
    required this.minutes,
    this.reason,
    this.status = 'pending',
    this.statusLabel = 'قيد الانتظار',
    this.decisionNote,
  });

  final int id;
  final String type;
  final DateTime workDate;
  final String fromTime;
  final String toTime;
  final int minutes;
  final String? reason;
  final String status;
  final String statusLabel;
  final String? decisionNote;

  bool get isPending => status == 'pending';
  bool get isApproved => status == 'approved';
  bool get canCancel => status == 'pending' || status == 'approved';
  String get window => '$fromTime - $toTime';

  factory AttendancePermissionItem.fromJson(Map<String, dynamic> json) {
    final type = json['type'];

    return AttendancePermissionItem(
      id: _toInt(json['id']),
      type: type is Map<String, dynamic>
          ? (type['name_ar'] as String? ?? '')
          : (json['type_name'] as String? ?? ''),
      workDate: _parseDate(json['work_date']) ?? DateTime.now(),
      fromTime: json['from_time'] as String? ?? '',
      toTime: json['to_time'] as String? ?? '',
      minutes: _toInt(json['minutes']),
      reason: json['reason'] as String?,
      status: json['status'] as String? ?? 'pending',
      statusLabel: json['status_label'] as String? ?? 'قيد الانتظار',
      decisionNote: json['decision_note'] as String?,
    );
  }
}

class LeaveBalance {
  const LeaveBalance({
    required this.typeId,
    required this.type,
    this.year = 0,
    this.balanceDays = 0,
    this.balanceHours = 0,
    this.usedDays = 0,
    this.annualDays = 0,
  });

  final int typeId;
  final String type;
  final int year;
  final double balanceDays;
  final double balanceHours;
  final double usedDays;
  final double annualDays;

  double get usedRatio =>
      annualDays <= 0 ? 0 : (usedDays / annualDays).clamp(0, 1).toDouble();

  factory LeaveBalance.fromJson(Map<String, dynamic> json) => LeaveBalance(
    typeId: _toInt(json['leave_type_id']),
    type: json['leave_type'] as String? ?? '',
    year: _toInt(json['year']),
    balanceDays: _toDouble(json['balance_days']),
    balanceHours: _toDouble(json['balance_hours']),
    usedDays: _toDouble(json['used_days']),
    annualDays: _toDouble(json['annual_days']),
  );
}

class LeaveTypeOption {
  const LeaveTypeOption({
    required this.id,
    required this.name,
    this.annualDays = 0,
    this.requiresApproval = true,
    this.deductsBalance = true,
  });

  final int id;
  final String name;
  final double annualDays;
  final bool requiresApproval;
  final bool deductsBalance;

  factory LeaveTypeOption.fromJson(Map<String, dynamic> json) =>
      LeaveTypeOption(
        id: _toInt(json['id']),
        name: json['name'] as String? ?? '',
        annualDays: _toDouble(json['annual_days']),
        requiresApproval: json['requires_approval'] != false,
        deductsBalance: json['deducts_balance'] != false,
      );
}

class LeaveApprovalStep {
  const LeaveApprovalStep({
    required this.level,
    required this.status,
    this.approverName,
    this.actedAt,
    this.notes,
  });

  final int level;
  final String status;
  final String? approverName;
  final DateTime? actedAt;
  final String? notes;

  bool get isApproved => status == 'approved';
  bool get isRejected => status == 'rejected';
  bool get isPending => status == 'pending';

  factory LeaveApprovalStep.fromJson(Map<String, dynamic> json) =>
      LeaveApprovalStep(
        level: _toInt(json['level'], 1),
        status: json['status'] as String? ?? 'pending',
        approverName: json['approver_name'] as String?,
        actedAt: _parseDate(json['acted_at']),
        notes: json['notes'] as String?,
      );
}

class LeaveRequestItem {
  const LeaveRequestItem({
    required this.id,
    required this.type,
    required this.startDate,
    required this.endDate,
    this.unit = 'days',
    this.days = 0,
    this.hours,
    this.reason,
    this.status = 'pending',
    this.statusLabel = 'قيد الانتظار',
    this.decisionNotes,
    this.decidedByName,
    this.decidedAt,
    this.hasAttachment = false,
    this.approvals = const [],
    this.submittedAt,
  });

  final int id;
  final String type;
  final DateTime startDate;
  final DateTime endDate;
  final String unit;
  final double days;
  final double? hours;
  final String? reason;
  final String status;
  final String statusLabel;
  final String? decisionNotes;
  final String? decidedByName;
  final DateTime? decidedAt;
  final bool hasAttachment;

  /// Manager → HR approval chain rows recorded by the server.
  final List<LeaveApprovalStep> approvals;
  final DateTime? submittedAt;

  bool get isPending => status == 'pending';
  bool get isApproved => status == 'approved';
  bool get isRejected => status == 'rejected';
  bool get isCancelled => status == 'cancelled';
  bool get canCancel => status == 'pending' || status == 'approved';

  String get durationLabel {
    if (unit == 'hours' && hours != null) {
      return '${hours!.toStringAsFixed(hours! % 1 == 0 ? 0 : 1)} ساعة';
    }
    if (unit == 'half_day') return 'نصف يوم';
    final value = days.toStringAsFixed(days % 1 == 0 ? 0 : 1);
    return '$value ${days == 1 ? 'يوم' : 'أيام'}';
  }

  LeaveRequestItem copyWith({
    String? status,
    String? statusLabel,
    String? decisionNotes,
    String? decidedByName,
    DateTime? decidedAt,
    List<LeaveApprovalStep>? approvals,
  }) => LeaveRequestItem(
    id: id,
    type: type,
    startDate: startDate,
    endDate: endDate,
    unit: unit,
    days: days,
    hours: hours,
    reason: reason,
    status: status ?? this.status,
    statusLabel: statusLabel ?? this.statusLabel,
    decisionNotes: decisionNotes ?? this.decisionNotes,
    decidedByName: decidedByName ?? this.decidedByName,
    decidedAt: decidedAt ?? this.decidedAt,
    hasAttachment: hasAttachment,
    approvals: approvals ?? this.approvals,
    submittedAt: submittedAt,
  );

  factory LeaveRequestItem.fromJson(Map<String, dynamic> json) =>
      LeaveRequestItem(
        id: _toInt(json['id']),
        type: json['leave_type'] as String? ?? '',
        startDate: _parseDate(json['start_date']) ?? DateTime.now(),
        endDate: _parseDate(json['end_date']) ?? DateTime.now(),
        unit: json['unit'] as String? ?? 'days',
        days: _toDouble(json['days']),
        hours: json['hours'] == null ? null : _toDouble(json['hours']),
        reason: json['reason'] as String?,
        status: json['status'] as String? ?? 'pending',
        statusLabel: json['status_label'] as String? ?? 'قيد الانتظار',
        decisionNotes: json['decision_notes'] as String?,
        decidedByName: json['decided_by_name'] as String?,
        decidedAt: _parseDate(json['decided_at']),
        hasAttachment: json['has_attachment'] == true,
        approvals: json['approvals'] is List
            ? (json['approvals'] as List)
                  .whereType<Map<String, dynamic>>()
                  .map(LeaveApprovalStep.fromJson)
                  .toList(growable: false)
            : const [],
        submittedAt: _parseDate(json['submitted_at']),
      );
}

class Holiday {
  const Holiday({
    required this.name,
    required this.startDate,
    required this.endDate,
  });

  final String name;
  final DateTime startDate;
  final DateTime endDate;

  int get days => endDate.difference(startDate).inDays + 1;

  factory Holiday.fromJson(Map<String, dynamic> json) => Holiday(
    name: json['name'] as String? ?? '',
    startDate: _parseDate(json['start_date']) ?? DateTime.now(),
    endDate: _parseDate(json['end_date']) ?? DateTime.now(),
  );
}

class AppNotification {
  const AppNotification({
    required this.id,
    required this.title,
    required this.body,
    this.type = 'info',
    this.readAt,
    this.createdAt,
  });

  final String id;
  final String title;
  final String body;
  final String type;
  final DateTime? readAt;
  final DateTime? createdAt;

  bool get isUnread => readAt == null;

  factory AppNotification.fromJson(Map<String, dynamic> json) =>
      AppNotification(
        id: json['id'].toString(),
        title: json['title'] as String? ?? 'إشعار',
        body: json['body'] as String? ?? '',
        type: json['type'] as String? ?? 'info',
        readAt: _parseDate(json['read_at']),
        createdAt: _parseDate(json['created_at']),
      );
}

class AppAnnouncement {
  const AppAnnouncement({
    required this.id,
    required this.title,
    required this.startDate,
    required this.endDate,
    this.body,
    this.type = 'leave',
    this.leaveType,
    this.days = 1,
    this.applied = false,
  });

  final int id;
  final String title;
  final String? body;
  final String type;
  final String? leaveType;
  final DateTime startDate;
  final DateTime endDate;
  final int days;
  final bool applied;

  bool get isHoliday => type == 'holiday';

  factory AppAnnouncement.fromJson(Map<String, dynamic> json) =>
      AppAnnouncement(
        id: (json['id'] as num?)?.toInt() ?? 0,
        title: json['title'] as String? ?? '',
        body: json['body'] as String?,
        type: json['type'] as String? ?? 'leave',
        leaveType: json['leave_type'] as String?,
        startDate: _parseDate(json['start_date']) ?? DateTime.now(),
        endDate: _parseDate(json['end_date']) ?? DateTime.now(),
        days: (json['days'] as num?)?.toInt() ?? 1,
        applied: json['applied'] as bool? ?? false,
      );
}

class DashboardSummary {
  const DashboardSummary({
    this.today,
    this.presentDays = 0,
    this.lateMinutes = 0,
    this.overtimeMinutes = 0,
    this.workedHours = 0,
    this.pendingLeaves = 0,
    this.balances = const [],
    this.upcomingHolidays = const [],
  });

  final AttendanceRecord? today;
  final int presentDays;
  final int lateMinutes;
  final int overtimeMinutes;
  final double workedHours;
  final int pendingLeaves;
  final List<LeaveBalance> balances;
  final List<Holiday> upcomingHolidays;

  factory DashboardSummary.fromJson(Map<String, dynamic> json) {
    final today = json['today'];
    final month = json['month'] is Map<String, dynamic>
        ? json['month'] as Map<String, dynamic>
        : const {};
    return DashboardSummary(
      today: today is Map<String, dynamic>
          ? AttendanceRecord.fromJson({
              ...today,
              'id': 0,
              'work_date': today['check_in_at'],
            })
          : null,
      presentDays: _toInt(month['present_days']),
      lateMinutes: _toInt(month['late_minutes']),
      overtimeMinutes: _toInt(month['overtime_minutes']),
      workedHours: _toDouble(month['worked_hours']),
      pendingLeaves: _toInt(json['pending_leave_requests']),
      balances: (json['balances'] as List<dynamic>? ?? const [])
          .whereType<Map<String, dynamic>>()
          .map(LeaveBalance.fromJson)
          .toList(),
      upcomingHolidays:
          (json['upcoming_holidays'] as List<dynamic>? ?? const [])
              .whereType<Map<String, dynamic>>()
              .map(Holiday.fromJson)
              .toList(),
    );
  }
}
