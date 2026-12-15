import 'package:flutter/foundation.dart';

import '../core/api/api_exception.dart';
import '../core/utils/format.dart';
import '../models/hr_models.dart';
import '../repositories/hr_repository.dart';

class LeaveState extends ChangeNotifier {
  LeaveState(this._repo);

  final HrRepository _repo;

  List<LeaveBalance> _balances = const [];
  List<LeaveTypeOption> _types = const [];
  List<LeaveRequestItem> _requests = const [];
  bool _loading = false;
  bool _submitting = false;
  String? _error;

  List<LeaveBalance> get balances => _balances;
  List<LeaveTypeOption> get types => _types;
  List<LeaveRequestItem> get requests => _requests;
  bool get loading => _loading;
  bool get submitting => _submitting;
  String? get error => _error;

  int get pendingCount =>
      _requests.where((request) => request.isPending).length;

  Future<void> load() async {
    _loading = true;
    _error = null;
    notifyListeners();
    try {
      final results = await Future.wait([
        _repo.balances(),
        _repo.leaveTypes(),
        _repo.leaves(),
      ]);
      _balances = results[0] as List<LeaveBalance>;
      _types = results[1] as List<LeaveTypeOption>;
      _requests = results[2] as List<LeaveRequestItem>;
    } on ApiException catch (e) {
      _error = e.message;
    }
    _loading = false;
    notifyListeners();
  }

  Future<LeaveRequestItem> submit({
    required int leaveTypeId,
    required DateTime startDate,
    required DateTime endDate,
    required String unit,
    String? reason,
    double? hours,
  }) async {
    _submitting = true;
    notifyListeners();
    try {
      final created = await _repo.submitLeave(
        leaveTypeId: leaveTypeId,
        startDate: formatIsoDate(startDate),
        endDate: formatIsoDate(endDate),
        unit: unit,
        reason: reason,
        hours: hours,
      );
      _requests = [created, ..._requests];
      await _refreshBalances();
      return created;
    } finally {
      _submitting = false;
      notifyListeners();
    }
  }

  Future<void> cancel(int id) async {
    await _repo.cancelLeave(id);
    _requests = [
      for (final request in _requests)
        if (request.id == id)
          LeaveRequestItem(
            id: request.id,
            type: request.type,
            startDate: request.startDate,
            endDate: request.endDate,
            unit: request.unit,
            days: request.days,
            hours: request.hours,
            reason: request.reason,
            status: 'cancelled',
            statusLabel: 'ملغي',
            submittedAt: request.submittedAt,
          )
        else
          request,
    ];
    await _refreshBalances();
    notifyListeners();
  }

  Future<void> _refreshBalances() async {
    try {
      _balances = await _repo.balances();
    } on ApiException {
      // Keep the previous balances; the request list stays authoritative.
    }
  }
}
