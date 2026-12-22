import 'package:flutter/foundation.dart';

import '../core/api/api_exception.dart';
import '../models/hr_models.dart';
import '../repositories/hr_repository.dart';

class PermissionState extends ChangeNotifier {
  PermissionState(this._repo);

  final HrRepository _repo;

  List<AttendancePermissionTypeOption> _types = const [];
  List<AttendancePermissionItem> _items = const [];
  bool _loading = false;
  bool _submitting = false;
  String? _error;

  List<AttendancePermissionTypeOption> get types => _types;
  List<AttendancePermissionItem> get items => _items;
  bool get loading => _loading;
  bool get submitting => _submitting;
  String? get error => _error;

  int get pendingCount => _items.where((item) => item.isPending).length;
  int get approvedMinutes => _items
      .where((item) => item.isApproved)
      .fold(0, (sum, item) => sum + item.minutes);

  Future<void> load() async {
    _loading = true;
    _error = null;
    notifyListeners();

    try {
      final results = await Future.wait([_repo.permissionTypes(), _repo.permissions()]);
      _types = results[0] as List<AttendancePermissionTypeOption>;
      _items = results[1] as List<AttendancePermissionItem>;
    } on ApiException catch (e) {
      _error = e.message;
    }

    _loading = false;
    notifyListeners();
  }

  Future<String> submit({
    required int typeId,
    required DateTime workDate,
    required String fromTime,
    required String toTime,
    String? reason,
  }) async {
    _submitting = true;
    notifyListeners();

    try {
      final created = await _repo.submitPermission(
        typeId: typeId,
        workDate: _date(workDate),
        fromTime: fromTime,
        toTime: toTime,
        reason: reason,
      );
      _items = [created, ..._items];
      return created.isPending ? 'تم إرسال طلب الإذن للموافقة.' : 'تم تسجيل الإذن.';
    } finally {
      _submitting = false;
      notifyListeners();
    }
  }

  Future<void> cancel(int id) async {
    await _repo.cancelPermission(id);
    await load();
  }

  String _date(DateTime date) =>
      '${date.year.toString().padLeft(4, '0')}-'
      '${date.month.toString().padLeft(2, '0')}-'
      '${date.day.toString().padLeft(2, '0')}';
}
