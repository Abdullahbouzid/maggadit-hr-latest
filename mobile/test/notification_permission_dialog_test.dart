import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:maggadit_hr/core/api/api_client.dart';
import 'package:maggadit_hr/core/notifications/push_service.dart';
import 'package:maggadit_hr/core/widgets/notification_permission_dialog.dart';
import 'package:maggadit_hr/repositories/hr_repository.dart';
import 'package:shared_preferences/shared_preferences.dart';

void main() {
  testWidgets('first launch shows the notification rationale once', (
    tester,
  ) async {
    SharedPreferences.setMockInitialValues({});
    final push = PushService(HrRepository(ApiClient()));

    await tester.pumpWidget(
      MaterialApp(
        home: Scaffold(
          body: Builder(
            builder: (context) => TextButton(
              onPressed: () => maybeAskNotificationPermission(context, push),
              child: const Text('ask'),
            ),
          ),
        ),
      ),
    );

    await tester.tap(find.text('ask'));
    await tester.pump();
    await tester.pump(const Duration(milliseconds: 200));
    await tester.pumpAndSettle();

    expect(find.text('Enable notifications'), findsOneWidget);
    expect(find.text('Enable now'), findsOneWidget);
    expect(find.text('Not now'), findsOneWidget);

    await tester.tap(find.text('Not now'));
    await tester.pumpAndSettle();

    expect(find.text('Enable notifications'), findsNothing);
    expect(await PushService.shouldAskPermission(), isFalse);

    // A second launch must stay quiet.
    await tester.tap(find.text('ask'));
    await tester.pump();
    await tester.pump(const Duration(milliseconds: 200));
    await tester.pumpAndSettle();

    expect(find.text('Enable notifications'), findsNothing);
  });
}
