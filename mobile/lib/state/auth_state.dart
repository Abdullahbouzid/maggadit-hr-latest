import 'dart:async';

import 'package:flutter/foundation.dart';

import '../core/api/api_exception.dart';
import '../core/notifications/push_service.dart';
import '../core/storage/session_store.dart';
import '../models/hr_models.dart';
import '../repositories/hr_repository.dart';

enum AuthStatus { booting, signedOut, signedIn }

class AuthState extends ChangeNotifier {
  AuthState(this._repo, this._store, {PushService? push}) : _push = push;

  final HrRepository _repo;
  final SessionStore _store;
  final PushService? _push;

  AuthStatus _status = AuthStatus.booting;
  Employee? _employee;
  String? _error;

  AuthStatus get status => _status;
  Employee? get employee => _employee;
  String? get error => _error;
  bool get isSignedIn => _status == AuthStatus.signedIn;

  /// Build-time demo shortcut: `--dart-define=PREVIEW_EMPLOYEE=... --dart-define=PREVIEW_PASSWORD=...`
  /// keeps the preview build signed in; release builds leave both empty.
  static const _previewEmployee = String.fromEnvironment('PREVIEW_EMPLOYEE');
  static const _previewPassword = String.fromEnvironment('PREVIEW_PASSWORD');

  Future<void> bootstrap() async {
    final token = await _store.readToken();
    final cached = await _store.readEmployee();

    if (token == null && _previewEmployee.isNotEmpty) {
      var ok = false;
      try {
        ok = await login(_previewEmployee, _previewPassword);
      } on ApiException {
        ok = false;
      }
      if (!ok) {
        _status = AuthStatus.signedOut;
        notifyListeners();
      }
      return;
    }

    if (token == null || cached == null) {
      _status = AuthStatus.signedOut;
      notifyListeners();
      return;
    }

    _repo.client.token = token;
    _employee = Employee.fromJson(cached);
    _status = AuthStatus.signedIn;
    notifyListeners();
    unawaited(_push?.start());

    try {
      final fresh = await _repo.me();
      _employee = fresh;
      await _store.saveEmployee(fresh.toJson());
      notifyListeners();
    } on ApiException catch (e) {
      if (e.isUnauthorized) {
        await logout();
      }
    }
  }

  Future<bool> login(String employeeNumber, String password) async {
    _error = null;
    try {
      final result = await _repo.login(
        employeeNumber: employeeNumber.trim(),
        password: password,
      );
      _repo.client.token = result.token;
      _employee = result.employee;
      await _store.save(result.token, result.employee.toJson());
      _status = AuthStatus.signedIn;
      notifyListeners();
      await _registerPushToken();
      await _push?.syncToken();
      unawaited(_push?.start());
      return true;
    } on ApiException catch (e) {
      _error = e.message;
      notifyListeners();
      return false;
    }
  }

  /// Build-time push token: `--dart-define=FCM_TOKEN=...` lets a device receive
  /// real pushes before firebase_messaging is wired into the app.
  static const _pushToken = String.fromEnvironment('FCM_TOKEN');

  Future<void> _registerPushToken() async {
    if (_pushToken.isEmpty) {
      return;
    }

    try {
      await _repo.registerDeviceToken(
        _pushToken,
        platform: defaultTargetPlatform == TargetPlatform.iOS ? 'ios' : 'android',
      );
    } on ApiException {
      // A failed token registration must never block sign-in.
    }
  }

  Future<void> logout() async {
    await _push?.stop();
    try {
      await _repo.logout();
    } catch (_) {
      // Token may already be revoked; local sign-out must still succeed.
    }
    _repo.client.token = null;
    _employee = null;
    _status = AuthStatus.signedOut;
    await _store.clear();
    notifyListeners();
  }
}
