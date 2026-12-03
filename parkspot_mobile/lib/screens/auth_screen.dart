import 'package:flutter/material.dart';
import '../models/parkspot_models.dart';
import '../services/api_service.dart';
import '../services/session_service.dart';
import '../theme/app_theme.dart';
import 'staff_nfc_screen.dart';

class AuthScreen extends StatefulWidget {
  final ValueChanged<MemberUser> onAuthenticated;

  const AuthScreen({super.key, required this.onAuthenticated});

  @override
  State<AuthScreen> createState() => _AuthScreenState();
}

class _AuthScreenState extends State<AuthScreen> {
  final ApiService _api = ApiService();
  final SessionService _session = SessionService();

  bool _isRegister = false;
  bool _loading = false;
  bool _obscurePass = true;
  String? _error;

  int _logoTapCount = 0;
  DateTime? _lastLogoTap;

  void _handleSecretLogoTap() {
    final now = DateTime.now();
    if (_lastLogoTap == null || now.difference(_lastLogoTap!) > const Duration(seconds: 2)) {
      _logoTapCount = 1;
    } else {
      _logoTapCount += 1;
    }
    _lastLogoTap = now;

    if (_logoTapCount >= 5) {
      _logoTapCount = 0;
      Navigator.of(context).push(
        AppTheme.fadeSlideRoute<void>(
          NfcBridgeScreen(onOpenServerSettings: _openServerSettings),
        ),
      );
    }
  }

  final _identifierCtrl = TextEditingController();
  final _passwordCtrl = TextEditingController();
  final _nameCtrl = TextEditingController();
  final _emailCtrl = TextEditingController();
  final _usernameCtrl = TextEditingController();

  @override
  void dispose() {
    _identifierCtrl.dispose();
    _passwordCtrl.dispose();
    _nameCtrl.dispose();
    _emailCtrl.dispose();
    _usernameCtrl.dispose();
    super.dispose();
  }

  Future<void> _submit() async {
    setState(() {
      _loading = true;
      _error = null;
    });

    try {
      MemberUser user;
      if (_isRegister) {
        if (_nameCtrl.text.trim().isEmpty ||
            _emailCtrl.text.trim().isEmpty ||
            _usernameCtrl.text.trim().length < 4 ||
            _passwordCtrl.text.length < 6) {
          throw ApiException('Please complete all fields (username min. 4 chars, password min. 6 chars).');
        }
        user = await _api.registerMember(
          namaLengkap: _nameCtrl.text,
          email: _emailCtrl.text,
          username: _usernameCtrl.text,
          password: _passwordCtrl.text,
        );
      } else {
        if (_identifierCtrl.text.trim().isEmpty || _passwordCtrl.text.isEmpty) {
          throw ApiException('Please enter your email or username and password.');
        }
        user = await _api.login(_identifierCtrl.text, _passwordCtrl.text);
        if (user.role != 'member') {
          await _session.clearUser();
          throw ApiException('This mobile app is for ParkSpot members only. Staff accounts sign in on the Web POS.');
        }
      }

      if (!mounted) return;
      widget.onAuthenticated(user);
    } on ApiException catch (e) {
      if (mounted) setState(() => _error = e.message);
    } catch (e) {
      if (mounted) setState(() => _error = e.toString());
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  Future<void> _openServerSettings() async {
    final current = await _session.getBaseUrl();
    if (!mounted) return;

    final ctrl = TextEditingController(text: current);
    String? testResult;
    bool? testOk;
    bool testing = false;

    await showDialog<void>(
      context: context,
      builder: (ctx) => StatefulBuilder(
        builder: (ctx, setDialogState) => AlertDialog(
          backgroundColor: AppColors.surface,
          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
          title: const Text('Server Connection', style: TextStyle(fontSize: 17, fontWeight: FontWeight.w700)),
          content: SingleChildScrollView(
            child: Column(
              mainAxisSize: MainAxisSize.min,
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                const Text(
                  'Set your ParkSpot Laravel server address:',
                  style: TextStyle(fontSize: 13, color: AppColors.ink2),
                ),
                const SizedBox(height: 12),
                TextField(
                  controller: ctrl,
                  style: AppTheme.mono(fontSize: 13),
                  decoration: const InputDecoration(
                    labelText: 'Server URL',
                    hintText: 'http://127.0.0.1:8000',
                  ),
                ),
                const SizedBox(height: 10),
                Wrap(
                  spacing: 8,
                  runSpacing: 6,
                  children: [
                    ActionChip(
                      label: const Text('USB (127.0.0.1)', style: TextStyle(fontSize: 11)),
                      onPressed: () => ctrl.text = 'http://127.0.0.1:8000',
                    ),
                    ActionChip(
                      label: const Text('Emulator (10.0.2.2)', style: TextStyle(fontSize: 11)),
                      onPressed: () => ctrl.text = 'http://10.0.2.2:8000',
                    ),
                  ],
                ),
                if (testResult != null) ...[
                  const SizedBox(height: 12),
                  Container(
                    width: double.infinity,
                    padding: const EdgeInsets.all(10),
                    decoration: BoxDecoration(
                      color: testOk == true ? AppColors.greenBg : AppColors.redBg,
                      borderRadius: BorderRadius.circular(8),
                      border: Border.all(
                        color: testOk == true ? AppColors.greenBorder : AppColors.redBorder,
                      ),
                    ),
                    child: Text(
                      testResult!,
                      style: TextStyle(
                        fontSize: 12,
                        fontWeight: FontWeight.w600,
                        color: testOk == true ? AppColors.greenText : AppColors.redText,
                      ),
                    ),
                  ),
                ],
              ],
            ),
          ),
          actions: [
            TextButton(
              onPressed: testing
                  ? null
                  : () async {
                      setDialogState(() {
                        testing = true;
                        testResult = null;
                      });
                      final ok = await _api.testConnection(ctrl.text);
                      setDialogState(() {
                        testing = false;
                        testOk = ok;
                        testResult = ok
                            ? 'Connected to ParkSpot API v2.'
                            : 'Cannot reach server. Ensure Laravel is running and USB adb reverse or Wi-Fi is active.';
                      });
                    },
              child: Text(testing ? 'Testing...' : 'Test'),
            ),
            TextButton(
              onPressed: () => Navigator.pop(ctx),
              child: const Text('Cancel'),
            ),
            ElevatedButton(
              style: ElevatedButton.styleFrom(minimumSize: const Size(88, 40)),
              onPressed: () async {
                await _session.setBaseUrl(ctrl.text);
                if (ctx.mounted) Navigator.pop(ctx);
              },
              child: const Text('Save'),
            ),
          ],
        ),
      ),
    );
  }

  InputDecoration _underlineInput({
    required String hint,
    Widget? suffixIcon,
  }) {
    return InputDecoration(
      filled: false,
      hintText: hint,
      hintStyle: const TextStyle(
        color: AppColors.inkMuted,
        fontSize: 15,
        fontWeight: FontWeight.w400,
      ),
      contentPadding: const EdgeInsets.symmetric(vertical: 14, horizontal: 2),
      border: const UnderlineInputBorder(
        borderSide: BorderSide(color: AppColors.lineStrong, width: 1.2),
      ),
      enabledBorder: const UnderlineInputBorder(
        borderSide: BorderSide(color: AppColors.lineStrong, width: 1.2),
      ),
      focusedBorder: const UnderlineInputBorder(
        borderSide: BorderSide(color: AppColors.brand, width: 2),
      ),
      errorBorder: const UnderlineInputBorder(
        borderSide: BorderSide(color: AppColors.red, width: 1.5),
      ),
      suffixIcon: suffixIcon,
      suffixIconConstraints: const BoxConstraints(minWidth: 36, minHeight: 36),
    );
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: AppColors.canvas,
      body: SafeArea(
        child: Stack(
          children: [
            Positioned(
              top: 8,
              right: 8,
              child: IconButton(
                tooltip: 'Server settings',
                onPressed: _openServerSettings,
                icon: const Icon(Icons.tune_rounded, color: AppColors.ink2, size: 22),
              ),
            ),
            Center(
              child: SingleChildScrollView(
                padding: const EdgeInsets.symmetric(horizontal: 28, vertical: 32),
                child: ConstrainedBox(
                  constraints: const BoxConstraints(maxWidth: 400),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.stretch,
                    children: [
                      Center(
                        child: GestureDetector(
                          behavior: HitTestBehavior.opaque,
                          onTap: _handleSecretLogoTap,
                          child: const ParkSpotLogo(markHeight: 36, fontSize: 25),
                        ),
                      ),
                      const SizedBox(height: 32),
                      // Minimalist underline tabs (matching ParkSpot Web)
                      Container(
                        decoration: const BoxDecoration(
                          border: Border(
                            bottom: BorderSide(color: AppColors.line, width: 1),
                          ),
                        ),
                        child: Row(
                          children: [
                            _tabButton('Sign In', !_isRegister, () {
                              setState(() {
                                _isRegister = false;
                                _error = null;
                              });
                            }),
                            _tabButton('Create Account', _isRegister, () {
                              setState(() {
                                _isRegister = true;
                                _error = null;
                              });
                            }),
                          ],
                        ),
                      ),
                      const SizedBox(height: 36),
                      if (_error != null) ...[
                        Container(
                          padding: const EdgeInsets.all(12),
                          decoration: BoxDecoration(
                            color: AppColors.redBg,
                            borderRadius: BorderRadius.circular(8),
                            border: const Border(
                              left: BorderSide(color: AppColors.red, width: 4),
                            ),
                          ),
                          child: Text(
                            _error!,
                            style: const TextStyle(
                              color: AppColors.redText,
                              fontSize: 13,
                              fontWeight: FontWeight.w500,
                            ),
                          ),
                        ),
                        const SizedBox(height: 20),
                      ],
                      AnimatedSize(
                        duration: const Duration(milliseconds: 200),
                        curve: Curves.easeOutCubic,
                        alignment: Alignment.topCenter,
                        child: AnimatedSwitcher(
                          duration: const Duration(milliseconds: 170),
                          switchInCurve: Curves.easeOut,
                          switchOutCurve: Curves.easeIn,
                          child: _isRegister
                              ? Column(
                                  key: const ValueKey('register_fields'),
                                  crossAxisAlignment: CrossAxisAlignment.stretch,
                                  children: [
                                    TextField(
                                      controller: _nameCtrl,
                                      textCapitalization: TextCapitalization.words,
                                      style: const TextStyle(fontSize: 15, color: AppColors.ink),
                                      decoration: _underlineInput(hint: 'Full Name'),
                                    ),
                                    const SizedBox(height: 18),
                                    TextField(
                                      controller: _usernameCtrl,
                                      style: const TextStyle(fontSize: 15, color: AppColors.ink),
                                      decoration: _underlineInput(hint: 'Username'),
                                    ),
                                    const SizedBox(height: 18),
                                    TextField(
                                      controller: _emailCtrl,
                                      keyboardType: TextInputType.emailAddress,
                                      style: const TextStyle(fontSize: 15, color: AppColors.ink),
                                      decoration: _underlineInput(hint: 'Email'),
                                    ),
                                    const SizedBox(height: 18),
                                  ],
                                )
                              : Column(
                                  key: const ValueKey('login_fields'),
                                  crossAxisAlignment: CrossAxisAlignment.stretch,
                                  children: [
                                    TextField(
                                      controller: _identifierCtrl,
                                      keyboardType: TextInputType.emailAddress,
                                      style: const TextStyle(fontSize: 15, color: AppColors.ink),
                                      decoration: _underlineInput(hint: 'Email or Username'),
                                    ),
                                    const SizedBox(height: 18),
                                  ],
                                ),
                        ),
                      ),
                      TextField(
                        controller: _passwordCtrl,
                        obscureText: _obscurePass,
                        style: const TextStyle(fontSize: 15, color: AppColors.ink),
                        onSubmitted: (_) => _loading ? null : _submit(),
                        decoration: _underlineInput(
                          hint: 'Password',
                          suffixIcon: IconButton(
                            onPressed: () => setState(() => _obscurePass = !_obscurePass),
                            icon: Icon(
                              _obscurePass ? Icons.visibility_off_outlined : Icons.visibility_outlined,
                              size: 20,
                              color: AppColors.ink2,
                            ),
                          ),
                        ),
                      ),
                      const SizedBox(height: 36),
                      Container(
                        decoration: BoxDecoration(
                          borderRadius: BorderRadius.circular(10),
                          boxShadow: [
                            BoxShadow(
                              color: AppColors.brand.withValues(alpha: 0.22),
                              blurRadius: 14,
                              offset: const Offset(0, 6),
                            ),
                          ],
                        ),
                        child: ElevatedButton(
                          style: ElevatedButton.styleFrom(
                            minimumSize: const Size.fromHeight(50),
                            shape: RoundedRectangleBorder(
                              borderRadius: BorderRadius.circular(10),
                            ),
                          ),
                          onPressed: _loading ? null : _submit,
                          child: _loading
                              ? const SizedBox(
                                  height: 20,
                                  width: 20,
                                  child: CircularProgressIndicator(
                                    strokeWidth: 2.2,
                                    color: Colors.white,
                                  ),
                                )
                              : Text(_isRegister ? 'Create Member Account' : 'Sign In'),
                        ),
                      ),
                    ],
                  ),
                ),
              ),
            ),
          ],
        ),
      ),
    );
  }

  Widget _tabButton(String label, bool active, VoidCallback onTap) {
    return Expanded(
      child: GestureDetector(
        behavior: HitTestBehavior.opaque,
        onTap: onTap,
        child: AnimatedContainer(
          duration: const Duration(milliseconds: 160),
          curve: Curves.easeOut,
          padding: const EdgeInsets.symmetric(vertical: 12),
          decoration: BoxDecoration(
            border: Border(
              bottom: BorderSide(
                color: active ? AppColors.brand : Colors.transparent,
                width: 2.5,
              ),
            ),
          ),
          child: Text(
            label,
            textAlign: TextAlign.center,
            style: TextStyle(
              fontSize: 14,
              fontWeight: active ? FontWeight.w700 : FontWeight.w500,
              color: active ? AppColors.brand : AppColors.ink2,
            ),
          ),
        ),
      ),
    );
  }
}
