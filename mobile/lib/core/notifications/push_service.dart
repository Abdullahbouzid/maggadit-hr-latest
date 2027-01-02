import 'dart:async';
import 'dart:convert';

import 'package:firebase_core/firebase_core.dart';
import 'package:firebase_messaging/firebase_messaging.dart';
import 'package:flutter/foundation.dart';
import 'package:flutter_local_notifications/flutter_local_notifications.dart';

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

  /// True when Firebase initialised successfully (google-services.json present).
  static bool get available => _available;

  String? _token;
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

  /// Request notification permission on first app launch (before sign-in),
  /// so the OS can later display push notifications for announcements,
  /// leave decisions and attendance events. Safe to call repeatedly.
  static Future<void> requestPermissionOnFirstLaunch() async {
    if (kIsWeb) return;
    try {
      await _initLocal();
      await _local
          .resolvePlatformSpecificImplementation<
              AndroidFlutterLocalNotificationsPlugin
          >()
          ?.requestNotificationsPermission();

      try {
        if (Firebase.apps.isEmpty) {
          await Firebase.initializeApp();
        }
        await FirebaseMessaging.instance.requestPermission(
          alert: true,
          badge: true,
          sound: true,
        );
        await FirebaseMessaging.instance
            .setForegroundNotificationPresentationOptions(
          alert: true,
          badge: true,
          sound: true,
        );
      } catch (_) {
        // Firebase not configured in this build; permission prompt skipped.
      }
    } catch (e) {
      debugPrint('push.permission.request_failed: $e');
    }
  }

  /// Call after sign-in (and after session restore): asks for permission,
  /// registers the FCM token and starts listening for messages.
  Future<void> start() async {
    if (_started || kIsWeb) return;
    _started = true;

    try {
      if (Firebase.apps.isEmpty) {
        await Firebase.initializeApp();
      }

      await _initLocal();

      final messaging = FirebaseMessaging.instance;
      await messaging.requestPermission(alert: true, badge: true, sound: true);
      await messaging.setForegroundNotificationPresentationOptions(
        alert: true,
        badge: true,
        sound: true,
      );

      // Android 13+ runtime permission: without it no notification can be
      // posted — including lock-screen banners.
      await _local
          .resolvePlatformSpecificImplementation<
            AndroidFlutterLocalNotificationsPlugin
          >()
          ?.requestNotificationsPermission();

      final token = await messaging.getToken();
      if (token != null) await _register(token);

      _tokenSub = messaging.onTokenRefresh.listen(_register);
      _messageSub = FirebaseMessaging.onMessage.listen(_handleForeground);
      _openedSub = FirebaseMessaging.onMessageOpenedApp.listen(
        (message) => onMessage?.call(message),
      );

      final initial = await messaging.getInitialMessage();
      if (initial != null) onMessage?.call(initial);

      _available = true;
    } catch (e) {
      // No google-services.json / APNs config in this build: stay silent.
      debugPrint('push.unavailable: $e');
      _available = false;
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
    } catch (e) {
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

    final token = _token;
    _token = null;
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
