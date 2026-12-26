import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:maggadit_hr/core/widgets/geofence_map.dart';

void main() {
  Widget wrap(Widget child) => MaterialApp(
    home: Directionality(
      textDirection: TextDirection.rtl,
      child: Scaffold(body: Center(child: SizedBox(width: 360, child: child))),
    ),
  );

  testWidgets('renders a fix inside the circle without errors', (tester) async {
    await tester.pumpWidget(
      wrap(
        const GeofenceMap(
          radiusM: 100,
          distanceM: 24,
          bearingDeg: 140,
          accuracyM: 12,
          inside: true,
        ),
      ),
    );

    expect(tester.takeException(), isNull);
    expect(find.byType(GeofenceMap), findsOneWidget);
  });

  testWidgets('renders an outside fix and the no-fix state', (tester) async {
    await tester.pumpWidget(
      wrap(
        const GeofenceMap(
          radiusM: 50,
          distanceM: 312,
          bearingDeg: 40,
          accuracyM: 22,
          inside: false,
        ),
      ),
    );
    expect(tester.takeException(), isNull);

    await tester.pumpWidget(
      wrap(
        const GeofenceMap(
          radiusM: 20,
          distanceM: 0,
          bearingDeg: 0,
          accuracyM: 0,
          inside: true,
          hasFix: false,
        ),
      ),
    );
    expect(tester.takeException(), isNull);
  });

  testWidgets('survives very small circles and wide frames', (tester) async {
    await tester.pumpWidget(
      wrap(
        const GeofenceMap(
          radiusM: 2,
          distanceM: 400,
          bearingDeg: 270,
          accuracyM: 65,
          inside: false,
          height: 160,
        ),
      ),
    );

    expect(tester.takeException(), isNull);
  });
}
