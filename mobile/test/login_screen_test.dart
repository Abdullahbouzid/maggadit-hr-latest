import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:maggadit_hr/features/auth/login_screen.dart';

void main() {
  testWidgets('login form starts empty and exposes no demo credentials', (
    tester,
  ) async {
    tester.view.physicalSize = const Size(1080, 2400);
    tester.view.devicePixelRatio = 3;
    addTearDown(tester.view.reset);

    await tester.pumpWidget(const MaterialApp(home: LoginScreen()));

    final fields = tester.widgetList<TextField>(find.byType(TextField)).toList();
    expect(fields, hasLength(2));
    for (final field in fields) {
      expect(field.controller!.text, isEmpty);
    }

    for (final field in fields) {
      expect(field.decoration?.hintText ?? '', isNot(contains('@')));
      expect(field.decoration?.hintText ?? '', isNot(contains('password')));
    }
    expect(find.textContaining('admin@'), findsNothing);
    expect(find.textContaining('تجريبي'), findsNothing);
  });
}
