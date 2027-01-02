import 'dart:async';

import 'package:firebase_messaging/firebase_messaging.dart';
import 'package:flutter/foundation.dart';
import 'package:flutter/material.dart';
import 'package:intl/date_symbol_data_local.dart';
import 'package:provider/provider.dart';

import 'app.dart';
import 'core/api/api_client.dart';
import 'core/i18n/app_l10n.dart';
import 'core/location/location_service.dart';
import 'core/notifications/push_service.dart';
import 'core/storage/session_store.dart';
import 'repositories/hr_repository.dart';
import 'state/attendance_state.dart';
import 'state/auth_state.dart';
import 'state/leave_state.dart';
import 'state/notification_state.dart';
import 'state/permission_state.dart';

Future<void> main() async {
  WidgetsFlutterBinding.ensureInitialized();
  await initializeDateFormatting('ar');

  final api = ApiClient();
  final repository = HrRepository(api);
  final sessionStore = SessionStore();
  final locale = LocaleController();
  await locale.load();

  if (!kIsWeb) {
    FirebaseMessaging.onBackgroundMessage(firebaseMessagingBackgroundHandler);
  }

  final notifications = NotificationState(repository);
  final push = PushService(
    repository,
    onMessage: (_) => notifications.load(),
  );

  runApp(
    MultiProvider(
      providers: [
        Provider<HrRepository>.value(value: repository),
        ChangeNotifierProvider<LocaleController>.value(value: locale),
        ChangeNotifierProvider(
          create: (_) =>
              AuthState(repository, sessionStore, push: push)..bootstrap(),
        ),
        ChangeNotifierProvider(
          create: (_) => AttendanceState(repository, LocationService()),
        ),
        ChangeNotifierProvider(create: (_) => LeaveState(repository)),
        ChangeNotifierProvider(create: (_) => PermissionState(repository)),
        ChangeNotifierProvider.value(value: notifications),
      ],
      child: const MaggaditApp(),
    ),
  );

  // Ask for notification permission on first launch so announcements and
  // attendance/leave pushes can reach the lock screen.
  unawaited(PushService.requestPermissionOnFirstLaunch());
}
