import 'dart:async';
import 'dart:convert';

import 'package:firebase_core/firebase_core.dart';
import 'package:firebase_messaging/firebase_messaging.dart';
import 'package:flutter/foundation.dart';
import 'package:flutter_local_notifications/flutter_local_notifications.dart';
import 'package:shared_preferences/shared_preferences.dart';

import '../../repositories/hr_repository.dart';

/// FCM background entry point (runs in its own isolate while the app is
/// terminated or in the background).
///
/// Messages that carry a `notification` block are already drawn by the OS on
/// the lock screen; data-only messages are promoted to a local notification.
@pragma('vm:entry-point')
Future<void> firebaseMessagingBackgroundHandler(RemoteMessage message) async {
  try {
    if (Firebase.apps.isEmpty) {
      await Firebase.initializeApp();
    }
  } catch (_) {
    // Firebase is not configured in this build.
  }

  if (message.notification == null) {
    await PushService.showLocal(
      title: message.data['title'] as String? ?? 'Maggadit Attendance',
      body: message.data['body'] as String? ?? '',
      payload: message.data.map((key, value) => MapEntry(key, '$value')),
    );
  }
}

/// Registers the device FCM token with the Laravel API and turns foreground
/// messages into heads-up notifications (lock-screen visible on Android because
/// the channel uses [Importance.max] and [NotificationVisibility.public]).
class PushService {
  PushService(this._repo, {this.onMessage});

  final HrRepository _repo;

  /// Fired when a push arrives or is tapped, so the notifications screen can
  /// refresh its list.
  final void Function(RemoteMessage message)? onMessage;

  static const channelId = 'maggadit_attendance';
  static const channelName = 'إشعارات الحضور والإجازات';
  static const channelDescription =
      'تنبيهات الحضور والانصراف وطلبات الإجازة والموافقات';

  static final FlutterLocalNotificationsPlugin _local =
      FlutterLocalNotificationsPlugin();
  static bool _localReady = false;
  static bool _available = false;

  /// One-shot flag so the in-app permission explanation is only shown on the
  /// first launch after install.
  static const permissionPromptedKey = 'push_permission_prompted_v1';

  /// Remember the OS permission result so the prompt can be skipped later.
  static const permissionGrantedKey = 'push_permission_granted_v1';

  /// True when Firebase initialised successfully (google-services.json present).
  static bool get available => _available;

  String? _token;
  String? _pendingToken;
  bool _started = false;
  StreamSubscription<String>? _tokenSub;
  StreamSubscription<RemoteMessage>? _messageSub;
  StreamSubscription<RemoteMessage>? _openedSub;

  static Future<void> _initLocal() async {
    if (_localReady || kIsWeb) return;

    await _local.initialize(
      settings: const InitializationSettings(
        android: AndroidInitializationSettings('@mipmap/ic_launcher'),
        iOS: DarwinInitializationSettings(
          requestAlertPermission: false,
          requestBadgePermission: false,
          requestSoundPermission: false,
        ),
      ),
    );

    await _local
        .resolvePlatformSpecificImplementation<
          AndroidFlutterLocalNotificationsPlugin
        >()
        ?.createNotificationChannel(
          const AndroidNotificationChannel(
            channelId,
            channelName,
            description: channelDescription,
            importance: Importance.max,
            playSound: true,
            enableVibration: true,
            showBadge: true,
            enableLights: true,
          ),
        );

    _localReady = true;
  }

  /// Shows a heads-up notification that also appears on the lock screen.
  static Future<void> showLocal({
    required String title,
    required String body,
    Map<String, String>? payload,
  }) async {
    if (kIsWeb) return;
    try {
      await _initLocal();
      await _local.show(
        id: DateTime.now().millisecondsSinceEpoch ~/ 1000,
        title: title,
        body: body,
        notificationDetails: const NotificationDetails(
          android: AndroidNotificationDetails(
            channelId,
            channelName,
            channelDescription: channelDescription,
            importance: Importance.max,
            priority: Priority.high,
            visibility: NotificationVisibility.public,
            playSound: true,
            enableVibration: true,
            enableLights: true,
          ),
          iOS: DarwinNotificationDetails(
            presentAlert: true,
            presentBanner: true,
            presentList: true,
            presentBadge: true,
            presentSound: true,
            interruptionLevel: InterruptionLevel.timeSensitive,
          ),
        ),
        payload: payload == null ? null : jsonEncode(payload),
      );
    } catch (e) {
      debugPrint('push.local.show_failed: $e');
    }
  }

  static Future<bool> shouldAskPermission() async {
    if (kIsWeb) return false;
    final prefs = await SharedPreferences.getInstance();
    return !(prefs.getBool(permissionPromptedKey) ?? false);
  }

  static Future<void> markPermissionPrompted() async {
    if (kIsWeb) return;
    final prefs = await SharedPreferences.getInstance();
    await prefs.setBool(permissionPromptedKey, true);
  }

  static Future<bool> lastPermissionGranted() async {
    if (kIsWeb) return false;
    final prefs = await SharedPreferences.getInstance();
    return prefs.getBool(permissionGrantedKey) ?? false;
  }

  /// Triggers the OS notification permission dialog (Android 13+ runtime
  /// permission / iOS alert+badge+sound). Safe to call before sign-in: the
  /// token is only registered once an authenticated session starts.
  Future<bool> requestPermission() async {
    if (kIsWeb) return false;

    try {
      if (Firebase.apps.isEmpty) {
        await Firebase.initializeApp();
      }

      await _initLocal();

      final settings = await FirebaseMessaging.instance.requestPermission(
        alert: true,
        badge: true,
        sound: true,
      );

      var granted =
          settings.authorizationStatus == AuthorizationStatus.authorized ||
          settings.authorizationStatus == AuthorizationStatus.provisional;

      if (!granted && defaultTargetPlatform == TargetPlatform.android) {
        // Android 13+ POST_NOTIFICATIONS can also be requested through the
        // local-notifications plugin; returns immediately if already answered.
        granted =
            await _local
                .resolvePlatformSpecificImplementation<
                  AndroidFlutterLocalNotificationsPlugin
                >()
                ?.requestNotificationsPermission() ??
            false;
      }

      final prefs = await SharedPreferences.getInstance();
      await prefs.setBool(permissionGrantedKey, granted);

      return granted;
    } catch (e) {
      debugPrint('push.permission.failed: $e');
      return false;
    }
  }

  /// Call after sign-in (and after session restore): asks for permission,
  /// registers the FCM token and starts listening for messages.
  ///
  /// Every step is isolated so a failure in local notifications, permissions
  /// or Firebase config never prevents the device token from reaching the API.
  Future<void> start() async {
    if (_started || kIsWeb) return;
    _started = true;

    try {
      if (Firebase.apps.isEmpty) {
        await Firebase.initializeApp();
      }
      _available = true;
    } catch (e) {
      debugPrint('push.firebase.init_failed: $e');
      _available = false;
      _started = false;
      return;
    }

    try {
      await _initLocal();
    } catch (e) {
      debugPrint('push.local.init_failed: $e');
    }

    // Obtain and persist the token first; notification permission is not a
    // prerequisite for FCM registration.
    await syncToken();

    try {
      final messaging = FirebaseMessaging.instance;
      final settings = await messaging.requestPermission(
        alert: true,
        badge: true,
        sound: true,
      );
      await messaging.setForegroundNotificationPresentationOptions(
        alert: true,
        badge: true,
        sound: true,
      );

      if (defaultTargetPlatform == TargetPlatform.android) {
        await _local
            .resolvePlatformSpecificImplementation<
              AndroidFlutterLocalNotificationsPlugin
            >()
            ?.requestNotificationsPermission();
      }

      final granted =
          settings.authorizationStatus == AuthorizationStatus.authorized ||
          settings.authorizationStatus == AuthorizationStatus.provisional;
      if (granted) {
        (await SharedPreferences.getInstance()).setBool(
          permissionGrantedKey,
          true,
        );
      }
    } catch (e) {
      debugPrint('push.permission.failed: $e');
    }

    try {
      await _tokenSub?.cancel();
      await _messageSub?.cancel();
      await _openedSub?.cancel();

      _tokenSub = FirebaseMessaging.instance.onTokenRefresh.listen((token) {
        _pendingToken = token;
        unawaited(_register(token));
      });
      _messageSub = FirebaseMessaging.onMessage.listen(_handleForeground);
      _openedSub = FirebaseMessaging.onMessageOpenedApp.listen(
        (message) => onMessage?.call(message),
      );

      final initial = await FirebaseMessaging.instance.getInitialMessage();
      if (initial != null) onMessage?.call(initial);
    } catch (e) {
      debugPrint('push.listeners.failed: $e');
    }
  }

  /// Fetches the current FCM token and registers it with the backend. Safe to
  /// call repeatedly (on login, on resume, after permission is granted).
  Future<void> syncToken() async {
    if (kIsWeb) return;

    try {
      if (Firebase.apps.isEmpty) {
        await Firebase.initializeApp();
      }
      _available = true;

      final token = await FirebaseMessaging.instance.getToken();
      final effective = (token != null && token.isNotEmpty)
          ? token
          : _pendingToken;

      if (effective != null && effective.isNotEmpty) {
        await _register(effective);
      }
    } catch (e) {
      debugPrint('push.token.fetch_failed: $e');
    }
  }

  Future<void> _handleForeground(RemoteMessage message) async {
    final title =
        message.notification?.title ??
        message.data['title'] as String? ??
        'Maggadit Attendance';
    final body =
        message.notification?.body ?? message.data['body'] as String? ?? '';

    await showLocal(
      title: title,
      body: body,
      payload: message.data.map((key, value) => MapEntry(key, '$value')),
    );
    onMessage?.call(message);
  }

  Future<void> _register(String token) async {
    _token = token;
    try {
      await _repo.registerDeviceToken(
        token,
        platform: defaultTargetPlatform == TargetPlatform.iOS
            ? 'ios'
            : 'android',
      );
      _pendingToken = null;
      debugPrint('push.token.registered');
    } catch (e) {
      // Keep it pending so the next login/resume retries the registration.
      _pendingToken = token;
      debugPrint('push.token.register_failed: $e');
    }
  }

  /// Call on logout: removes the token from the server so the signed-out
  /// device stops receiving another employee's notifications.
  Future<void> stop() async {
    await _tokenSub?.cancel();
    await _messageSub?.cancel();
    await _openedSub?.cancel();
    _tokenSub = null;
    _messageSub = null;
    _openedSub = null;

    final token = _token ?? _pendingToken;
    _token = null;
    _pendingToken = null;
    _started = false;

    if (token != null) {
      try {
        await _repo.unregisterDeviceToken(token);
      } catch (_) {
        // Best effort — the account is already signed out locally.
      }
    }
  }
}
