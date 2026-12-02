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
        MaterialPageRoute<void>(
          builder: (_) => NfcBridgeScreen(onOpenServerSettings: _openServerSettings),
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
          throw ApiException('Fill in all fields (username min. 4 chars, password min. 6 chars).');
        }
        user = await _api.registerMember(
          namaLengkap: _nameCtrl.text,
          email: _emailCtrl.text,
          username: _usernameCtrl.text,
          password: _passwordCtrl.text,
        );
      } else {
        if (_identifierCtrl.text.trim().isEmpty || _passwordCtrl.text.isEmpty) {
          throw ApiException('Enter your email or username and password.');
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
          title: const Text('Server connection', style: TextStyle(fontSize: 17, fontWeight: FontWeight.w700)),
          content: SingleChildScrollView(
            child: Column(
              mainAxisSize: MainAxisSize.min,
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                LabeledField(
                  label: 'Server URL',
                  controller: ctrl,
                  hint: 'http://127.0.0.1:8000',
                  style: AppTheme.mono(fontSize: 13),
                ),
                const SizedBox(height: 10),
                Row(
                  children: [
                    _presetButton('USB (127.0.0.1)', () => ctrl.text = 'http://127.0.0.1:8000'),
                    const SizedBox(width: 8),
                    _presetButton('Emulator (10.0.2.2)', () => ctrl.text = 'http://10.0.2.2:8000'),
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
                            : 'Cannot reach server. Check Laravel server and USB adb reverse.';
                      });
                    },
              child: Text(testing ? 'Testing...' : 'Test'),
            ),
            TextButton(onPressed: () => Navigator.pop(ctx), child: const Text('Cancel')),
            ElevatedButton(
              style: ElevatedButton.styleFrom(minimumSize: const Size(84, 38)),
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

  Widget _presetButton(String label, VoidCallback onTap) {
    return InkWell(
      onTap: onTap,
      borderRadius: BorderRadius.circular(6),
      child: Container(
        padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 6),
        decoration: BoxDecoration(
          color: AppColors.fill,
          borderRadius: BorderRadius.circular(6),
          border: Border.all(color: AppColors.line),
        ),
        child: Text(label, style: const TextStyle(fontSize: 11, fontWeight: FontWeight.w600, color: AppColors.ink2)),
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: AppColors.canvas,
      body: SafeArea(
        child: SingleChildScrollView(
          padding: const EdgeInsets.symmetric(horizontal: 24, vertical: 16),
          child: Center(
            child: ConstrainedBox(
              constraints: const BoxConstraints(maxWidth: 420),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.stretch,
                children: [
                  Row(
                    mainAxisAlignment: MainAxisAlignment.spaceBetween,
                    children: [
                      GestureDetector(
                        behavior: HitTestBehavior.opaque,
                        onTap: _handleSecretLogoTap,
                        child: const ParkSpotLogo(markHeight: 30, fontSize: 21),
                      ),
                      IconButton(
                        tooltip: 'Server connection',
                        onPressed: _openServerSettings,
                        icon: const Icon(Icons.tune_rounded, color: AppColors.ink2, size: 21),
                      ),
                    ],
                  ),
                  const SizedBox(height: 36),
                  Text(
                    _isRegister ? 'Create your account' : 'Sign in to ParkSpot',
                    style: const TextStyle(
                      fontSize: 26,
                      fontWeight: FontWeight.w700,
                      letterSpacing: -0.5,
                      color: AppColors.ink,
                    ),
                  ),
                  const SizedBox(height: 6),
                  Text(
                    _isRegister
                        ? 'Register as a member to reserve slots and manage vehicles.'
                        : 'Enter your account details to continue.',
                    style: const TextStyle(fontSize: 14, color: AppColors.ink2),
                  ),
                  const SizedBox(height: 24),

                  // Flat underline tabs (matches ParkSpot Web v2)
                  Container(
                    decoration: const BoxDecoration(
                      border: Border(bottom: BorderSide(color: AppColors.line)),
                    ),
                    child: Row(
                      children: [
                        _tab('Sign In', !_isRegister, () {
                          setState(() {
                            _isRegister = false;
                            _error = null;
                          });
                        }),
                        const SizedBox(width: 24),
                        _tab('Create Account', _isRegister, () {
                          setState(() {
                            _isRegister = true;
                            _error = null;
                          });
                        }),
                      ],
                    ),
                  ),
                  const SizedBox(height: 24),

                  if (_error != null) ...[
                    InlineAlert(message: _error!),
                    const SizedBox(height: 18),
                  ],

                  if (_isRegister) ...[
                    LabeledField(
                      label: 'Full name',
                      controller: _nameCtrl,
                      hint: 'e.g. Andi Pratama',
                      textCapitalization: TextCapitalization.words,
                    ),
                    const SizedBox(height: 14),
                    LabeledField(
                      label: 'Email',
                      controller: _emailCtrl,
                      hint: 'name@email.com',
                      keyboardType: TextInputType.emailAddress,
                    ),
                    const SizedBox(height: 14),
                    LabeledField(
                      label: 'Username',
                      controller: _usernameCtrl,
                      hint: 'Minimum 4 characters',
                    ),
                    const SizedBox(height: 14),
                  ] else ...[
                    LabeledField(
                      label: 'Email or username',
                      controller: _identifierCtrl,
                      hint: 'Enter your email or username',
                      keyboardType: TextInputType.emailAddress,
                    ),
                    const SizedBox(height: 14),
                  ],

                  LabeledField(
                    label: 'Password',
                    controller: _passwordCtrl,
                    hint: _isRegister ? 'Minimum 6 characters' : 'Enter your password',
                    obscureText: _obscurePass,
                    onSubmitted: (_) => _loading ? null : _submit(),
                    suffixIcon: IconButton(
                      onPressed: () => setState(() => _obscurePass = !_obscurePass),
                      icon: Icon(
                        _obscurePass ? Icons.visibility_outlined : Icons.visibility_off_outlined,
                        size: 20,
                        color: AppColors.ink2,
                      ),
                    ),
                  ),
                  const SizedBox(height: 24),

                  ElevatedButton(
                    onPressed: _loading ? null : _submit,
                    child: _loading
                        ? const SizedBox(
                            height: 20,
                            width: 20,
                            child: CircularProgressIndicator(strokeWidth: 2.2, color: Colors.white),
                          )
                        : Text(_isRegister ? 'Create Member Account' : 'Sign In'),
                  ),
                ],
              ),
            ),
          ),
        ),
      ),
    );
  }

  Widget _tab(String label, bool active, VoidCallback onTap) {
    return GestureDetector(
      onTap: onTap,
      behavior: HitTestBehavior.opaque,
      child: Container(
        padding: const EdgeInsets.only(bottom: 11),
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
          style: TextStyle(
            fontSize: 14,
            fontWeight: active ? FontWeight.w700 : FontWeight.w500,
            color: active ? AppColors.brand : AppColors.ink2,
          ),
        ),
      ),
    );
  }
}
