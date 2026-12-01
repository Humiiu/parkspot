import 'package:firebase_core/firebase_core.dart';
import 'package:flutter/material.dart';
import 'firebase_options.dart';
import 'models/parkspot_models.dart';
import 'screens/auth_screen.dart';
import 'screens/main_shell.dart';
import 'screens/staff_nfc_screen.dart';
import 'services/session_service.dart';
import 'theme/app_theme.dart';

void main() async {
  WidgetsFlutterBinding.ensureInitialized();
  if (Firebase.apps.isEmpty) {
    try {
      await Firebase.initializeApp(
        options: DefaultFirebaseOptions.currentPlatform,
      );
    } on FirebaseException catch (e) {
      if (e.code != 'duplicate-app') rethrow;
    }
  }
  runApp(const ParkSpotMobileApp());
}

class ParkSpotMobileApp extends StatelessWidget {
  const ParkSpotMobileApp({super.key});

  @override
  Widget build(BuildContext context) {
    return MaterialApp(
      title: 'ParkSpot',
      debugShowCheckedModeBanner: false,
      theme: AppTheme.lightTheme,
      home: const _RootGate(),
    );
  }
}

class _RootGate extends StatefulWidget {
  const _RootGate();

  @override
  State<_RootGate> createState() => _RootGateState();
}

class _RootGateState extends State<_RootGate> {
  final SessionService _session = SessionService();
  bool _checking = true;
  MemberUser? _user;

  @override
  void initState() {
    super.initState();
    _restoreSession();
  }

  Future<void> _restoreSession() async {
    final saved = await _session.getUser();
    if (!mounted) return;
    setState(() {
      _user = saved;
      _checking = false;
    });
  }

  Future<void> _handleSignOut() async {
    await _session.clearUser();
    if (mounted) {
      setState(() => _user = null);
    }
  }

  @override
  Widget build(BuildContext context) {
    if (_checking) {
      return const Scaffold(
        backgroundColor: AppColors.canvas,
        body: Center(child: CircularProgressIndicator(color: AppColors.brand)),
      );
    }

    final user = _user;
    if (user == null) {
      return AuthScreen(
        onAuthenticated: (loggedIn) => setState(() => _user = loggedIn),
      );
    }

    // Role `petugas` otomatis diarahkan ke layar NFC Reader untuk membuka shift Web POS via kartu identitas.
    if (user.isStaff) {
      return StaffNfcScreen(
        staffUser: user,
        onSignOut: _handleSignOut,
      );
    }

    return MainShell(
      user: user,
      onSignOut: _handleSignOut,
    );
  }
}
