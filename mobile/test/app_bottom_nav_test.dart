import 'package:flutter/material.dart' hide Text;
import 'package:flutter_test/flutter_test.dart';
import 'package:maggadit_hr/features/shell/app_bottom_nav.dart';

Widget _host({required int index, required ValueChanged<int> onSelect}) {
  return MaterialApp(
    home: Scaffold(
      body: const SizedBox.expand(),
      bottomNavigationBar: AppBottomNav(index: index, onSelect: onSelect),
    ),
  );
}

void main() {
  testWidgets('bottom nav shows the four tabs and the punch button', (
    tester,
  ) async {
    tester.view.physicalSize = const Size(390 * 3, 844 * 3);
    tester.view.devicePixelRatio = 3;
    addTearDown(tester.view.reset);

    await tester.pumpWidget(_host(index: 0, onSelect: (_) {}));

    expect(find.text('الرئيسية'), findsOneWidget);
    expect(find.text('سجلي'), findsOneWidget);
    expect(find.text('الإجازات'), findsOneWidget);
    expect(find.text('ملفي'), findsOneWidget);
    expect(find.byIcon(Icons.fingerprint_rounded), findsOneWidget);
  });

  testWidgets('tapping tabs reports their destination index', (tester) async {
    final taps = <int>[];
    await tester.pumpWidget(_host(index: 0, onSelect: taps.add));

    await tester.tap(find.text('سجلي'));
    await tester.tap(find.byIcon(Icons.fingerprint_rounded));
    await tester.tap(find.text('الإجازات'));
    await tester.tap(find.text('ملفي'));

    expect(taps, [1, 2, 3, 4]);
  });

  testWidgets('active tab uses the brand highlight', (tester) async {
    await tester.pumpWidget(_host(index: 3, onSelect: (_) {}));
    await tester.pumpAndSettle();

    final leaves = tester.widget<Icon>(
      find.byIcon(Icons.event_note_rounded),
    );
    final home = tester.widget<Icon>(find.byIcon(Icons.home_outlined));
    expect(leaves.color, isNot(home.color));
  });
}
