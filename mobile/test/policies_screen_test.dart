import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:maggadit_hr/features/policies/policies_screen.dart';

void main() {
  testWidgets('policies screen shows privacy and location sections', (tester) async {
    await tester.pumpWidget(const MaterialApp(home: PoliciesScreen()));
    await tester.pumpAndSettle();

    expect(find.text('سياسة الخصوصية'), findsOneWidget);
    expect(find.text('بيانات الموقع الجغرافي'), findsOneWidget);
  });

  testWidgets('language toggle switches to english copy', (tester) async {
    await tester.pumpWidget(const MaterialApp(home: PoliciesScreen()));
    await tester.pumpAndSettle();

    await tester.tap(find.byType(Switch));
    await tester.pumpAndSettle();

    expect(find.text('Privacy policy'), findsOneWidget);
    expect(find.text('سياسة الخصوصية'), findsNothing);
  });
}
