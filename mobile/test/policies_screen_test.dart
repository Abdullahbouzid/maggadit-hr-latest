import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:provider/provider.dart';
import 'package:maggadit_hr/core/i18n/app_l10n.dart';
import 'package:maggadit_hr/features/policies/policies_screen.dart';

Widget _wrap({required String localeCode}) {
  return ChangeNotifierProvider(
    create: (_) => LocaleController(code: localeCode),
    child: MaterialApp(
      locale: Locale(localeCode),
      home: const PoliciesScreen(),
    ),
  );
}

void main() {
  testWidgets('policies screen shows privacy and location sections', (
    tester,
  ) async {
    await tester.pumpWidget(_wrap(localeCode: 'ar'));
    await tester.pumpAndSettle();

    expect(find.text('سياسة الخصوصية'), findsOneWidget);
    expect(find.text('بيانات الموقع الجغرافي'), findsOneWidget);
  });

  testWidgets('language toggle switches copy to english', (tester) async {
    await tester.pumpWidget(_wrap(localeCode: 'ar'));
    await tester.pumpAndSettle();

    await tester.tap(find.byType(Switch));
    await tester.pumpAndSettle();

    expect(find.text('Privacy policy'), findsOneWidget);
    expect(find.text('سياسة الخصوصية'), findsNothing);
  });
}
