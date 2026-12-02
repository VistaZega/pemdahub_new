import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:pembdahub_mobile/main.dart';

void main() {
  testWidgets('PembdaHubApp renders splash screen', (WidgetTester tester) async {
    await tester.pumpWidget(const PembdaHubApp());
    expect(find.byType(MaterialApp), findsOneWidget);
    await tester.pump(const Duration(seconds: 1));
  });
}
