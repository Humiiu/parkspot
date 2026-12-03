import 'dart:convert';
import 'package:shared_preferences/shared_preferences.dart';
import '../models/parkspot_models.dart';

class SessionService {
  static const String _keyUser = 'parkspot_user_v2';
  static const String _keyBaseUrl = 'parkspot_api_base_url';

  /// Default menggunakan 127.0.0.1:8000 (kompatibel langsung dengan USB `adb reverse tcp:8000 tcp:8000`).
  static const String defaultBaseUrl = 'http://127.0.0.1:8000';
  static String? _cachedBaseUrl;

  Future<String> getBaseUrl() async {
    if (_cachedBaseUrl != null) return _cachedBaseUrl!;
    final prefs = await SharedPreferences.getInstance();
    final saved = prefs.getString(_keyBaseUrl);
    if (saved == null || saved.trim().isEmpty) {
      _cachedBaseUrl = defaultBaseUrl;
      return defaultBaseUrl;
    }
    _cachedBaseUrl = saved.trim().replaceAll(RegExp(r'/+$'), '');
    return _cachedBaseUrl!;
  }

  Future<void> setBaseUrl(String url) async {
    final prefs = await SharedPreferences.getInstance();
    var clean = url.trim().replaceAll(RegExp(r'/+$'), '');
    if (clean.isNotEmpty && !clean.startsWith('http://') && !clean.startsWith('https://')) {
      clean = 'http://$clean';
    }
    final resolved = clean.isEmpty ? defaultBaseUrl : clean;
    _cachedBaseUrl = resolved;
    await prefs.setString(_keyBaseUrl, resolved);
  }

  Future<MemberUser?> getUser() async {
    final prefs = await SharedPreferences.getInstance();
    final raw = prefs.getString(_keyUser);
    if (raw == null || raw.isEmpty) return null;
    try {
      final decoded = jsonDecode(raw);
      if (decoded is Map<String, dynamic>) {
        return MemberUser.fromJson(decoded);
      }
    } catch (_) {}
    return null;
  }

  Future<void> saveUser(MemberUser user) async {
    final prefs = await SharedPreferences.getInstance();
    await prefs.setString(_keyUser, jsonEncode(user.toJson()));
  }

  Future<void> clearUser() async {
    final prefs = await SharedPreferences.getInstance();
    await prefs.remove(_keyUser);
  }
}
