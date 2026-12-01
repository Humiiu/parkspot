import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:parkspot_mobile/screens/auth_screen.dart';
import 'package:parkspot_mobile/theme/app_theme.dart';

void main() {
  testWidgets('AuthScreen renders Sign In and Create Account tabs cleanly', (tester) async {
    await tester.pumpWidget(
      MaterialApp(
        theme: AppTheme.lightTheme,
        home: AuthScreen(onAuthenticated: (_) {}),
      ),
    );
    await tester.pump();

    expect(find.text('Sign In'), findsWidgets);
    expect(find.text('Create Account'), findsOneWidget);

    await tester.tap(find.text('Create Account'));
    await tester.pump();
    expect(find.text('Create Member Account'), findsOneWidget);
  });
}
