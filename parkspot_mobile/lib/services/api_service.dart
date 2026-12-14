import 'dart:async';
import 'dart:convert';
import 'package:http/http.dart' as http;
import '../models/parkspot_models.dart';
import 'session_service.dart';

class ApiException implements Exception {
  final String message;
  final int statusCode;

  ApiException(this.message, [this.statusCode = 0]);

  @override
  String toString() => message;
}

class ApiService {
  final SessionService _session = SessionService();
  static final http.Client _client = http.Client();
  static const Duration _timeout = Duration(seconds: 10);

  // In-memory SWR cache & in-flight deduplication (0ms screen render saat pindah halaman)
  static List<MallLocation>? _locationsCache;
  static final Map<String, Map<String, dynamic>> _ticketCache = {};
  static final Map<String, Map<String, dynamic>> _historyCache = {};
  static final Map<String, List<VehicleItem>> _vehiclesCache = {};
  static final Map<String, Map<String, dynamic>> _slotsCache = {};
  static final Map<String, Future<Map<String, dynamic>>> _inFlightTicket = {};

  static void clearCache() {
    _locationsCache = null;
    _ticketCache.clear();
    _historyCache.clear();
    _vehiclesCache.clear();
    _slotsCache.clear();
    _inFlightTicket.clear();
  }

  List<MallLocation>? peekLocations() => _locationsCache;
  Map<String, dynamic>? peekActiveTicket(String idUser) => _ticketCache[idUser];
  Map<String, dynamic>? peekUserTransactions(String idUser) => _historyCache[idUser];
  List<VehicleItem>? peekUserVehicles(String idUser) => _vehiclesCache[idUser];
  Map<String, dynamic>? peekLocationSlots(String idLokasi) => _slotsCache[idLokasi];

  Future<Uri> _uri(String path, [Map<String, String>? query]) async {
    final base = await _session.getBaseUrl();
    final full = '$base/api/v2$path';
    return Uri.parse(full).replace(queryParameters: query);
  }

  Map<String, String> get _headers => const {
        'Accept': 'application/json',
        'Content-Type': 'application/json',
      };

  Future<Map<String, String>> _authHeaders() async {
    final token = await _session.getToken();
    if (token == null || token.isEmpty) return _headers;
    return {
      ..._headers,
      'Authorization': 'Bearer $token',
    };
  }

  Map<String, dynamic> _decode(http.Response res) {
    Map<String, dynamic> body;
    try {
      final parsed = jsonDecode(res.body);
      body = parsed is Map<String, dynamic> ? parsed : {'message': res.body};
    } catch (_) {
      body = {'message': 'Unexpected server response (${res.statusCode}).'};
    }

    if (res.statusCode >= 400 || body['success'] == false) {
      String msg = (body['message'] ?? 'Request failed (${res.statusCode}).').toString();
      if (body['errors'] is Map && (body['errors'] as Map).isNotEmpty) {
        final firstErr = (body['errors'] as Map).values.first;
        if (firstErr is List && firstErr.isNotEmpty) {
          msg = firstErr.first.toString();
        }
      }
      throw ApiException(msg, res.statusCode);
    }
    return body;
  }

  Future<Map<String, dynamic>> _get(String path, [Map<String, String>? query]) async {
    try {
      final uri = await _uri(path, query);
      final headers = await _authHeaders();
      final res = await _client.get(uri, headers: headers).timeout(_timeout);
      return _decode(res);
    } on ApiException {
      rethrow;
    } on TimeoutException {
      throw ApiException('Connection timed out. Check your Server URL and network.');
    } catch (e) {
      throw ApiException('Cannot reach ParkSpot server. Check Server URL in settings.');
    }
  }

  Future<Map<String, dynamic>> _post(String path, Map<String, dynamic> payload) async {
    try {
      final uri = await _uri(path);
      final headers = await _authHeaders();
      final res = await _client
          .post(uri, headers: headers, body: jsonEncode(payload))
          .timeout(_timeout);
      return _decode(res);
    } on ApiException {
      rethrow;
    } on TimeoutException {
      throw ApiException('Connection timed out. Check your Server URL and network.');
    } catch (_) {
      throw ApiException('Cannot reach ParkSpot server. Check Server URL in settings.');
    }
  }

  Future<bool> testConnection([String? customBaseUrl]) async {
    try {
      final base = (customBaseUrl ?? await _session.getBaseUrl())
          .trim()
          .replaceAll(RegExp(r'/+$'), '');
      final normalized =
          base.startsWith('http://') || base.startsWith('https://')
              ? base
              : 'http://$base';
      final res = await http
          .get(Uri.parse('$normalized/api/v2/health'), headers: _headers)
          .timeout(const Duration(seconds: 5));
      return res.statusCode == 200;
    } catch (_) {
      return false;
    }
  }

  Future<MemberUser> login(String identifier, String password) async {
    final res = await _post('/auth/login', {
      'identifier': identifier.trim(),
      'password': password,
    });
    final user = MemberUser.fromJson(Map<String, dynamic>.from(res['user'] as Map));
    await _session.saveUser(user, token: res['token']?.toString());
    return user;
  }

  Future<MemberUser> registerMember({
    required String namaLengkap,
    required String email,
    required String username,
    required String password,
  }) async {
    final res = await _post('/auth/register', {
      'nama_lengkap': namaLengkap.trim(),
      'email': email.trim(),
      'username': username.trim(),
      'password': password,
    });
    final user = MemberUser.fromJson(Map<String, dynamic>.from(res['user'] as Map));
    await _session.saveUser(user, token: res['token']?.toString());
    return user;
  }

  Future<List<MallLocation>> getLocations() async {
    final res = await _get('/locations');
    final list = (res['data'] as List?) ?? [];
    final parsed = list
        .whereType<Map>()
        .map((m) => MallLocation.fromJson(Map<String, dynamic>.from(m)))
        .toList();
    _locationsCache = parsed;
    return parsed;
  }

  Future<Map<String, dynamic>> getLocationSlots({
    required String idLokasi,
    String? waktuMulaiIso,
    int durasiJam = 2,
    String jenis = 'mobil',
  }) async {
    final query = <String, String>{
      'durasi_jam': durasiJam.toString(),
      'jenis': jenis,
    };
    if (waktuMulaiIso != null && waktuMulaiIso.isNotEmpty) {
      query['waktu_mulai'] = waktuMulaiIso;
    }
    final res = await _get('/locations/$idLokasi/slots', query);
    final data = Map<String, dynamic>.from((res['data'] as Map?) ?? {});

    final areas = ((data['areas'] as List?) ?? [])
        .whereType<Map>()
        .map((m) => ParkingArea.fromJson(Map<String, dynamic>.from(m)))
        .toList();
    final zones = ((data['zones'] as List?) ?? [])
        .whereType<Map>()
        .map((m) => ParkingZone.fromJson(Map<String, dynamic>.from(m)))
        .toList();
    final slots = ((data['slots'] as List?) ?? [])
        .whereType<Map>()
        .map((m) => ParkingSlot.fromJson(Map<String, dynamic>.from(m)))
        .toList();

    final parsed = {
      'areas': areas,
      'zones': zones,
      'slots': slots,
      'recommended_slot': data['recommended_slot']?.toString(),
      'recommended_zone': data['recommended_zone']?.toString(),
      'buffer_booking_menit': (data['buffer_booking_menit'] as num?)?.toInt() ?? 30,
      'tariff': Map<String, dynamic>.from((data['tariff'] as Map?) ?? {}),
    };
    _slotsCache[idLokasi] = parsed;
    return parsed;
  }

  Future<ActiveTicket> createBooking({
    required String idLokasi,
    required String idUser,
    required String platNomor,
    required String waktuMulaiIso,
    required int durasiJam,
    String? idSlot,
    String jenisKendaraan = 'mobil',
  }) async {
    final res = await _post('/bookings', {
      'id_lokasi': idLokasi,
      'id_user': idUser,
      'plat_nomor': platNomor,
      'waktu_mulai': waktuMulaiIso,
      'durasi_jam': durasiJam,
      if (idSlot != null && idSlot.isNotEmpty) 'id_slot': idSlot,
      'jenis_kendaraan': jenisKendaraan,
    });
    _slotsCache.remove(idLokasi);
    _ticketCache.remove(idUser);
    return ActiveTicket.fromJson(Map<String, dynamic>.from(res['data'] as Map));
  }

  Future<void> cancelBooking({
    required String idLokasi,
    required String idParkir,
    required String idUser,
  }) async {
    await _post('/bookings/$idLokasi/$idParkir/cancel', {
      'id_user': idUser,
    });
    _slotsCache.remove(idLokasi);
    _ticketCache.remove(idUser);
    _historyCache.remove(idUser);
  }

  Future<Map<String, dynamic>> getActiveTicket(String idUser) async {
    final existing = _inFlightTicket[idUser];
    if (existing != null) return existing;

    final future = () async {
      final res = await _get('/users/$idUser/active-ticket');
      final data = Map<String, dynamic>.from((res['data'] as Map?) ?? {});
      final rawActive = data['active_ticket'];
      final rawRecent = (data['recent_tickets'] as List?) ?? [];

      final parsed = {
        'active_ticket': rawActive is Map
            ? ActiveTicket.fromJson(Map<String, dynamic>.from(rawActive))
            : null,
        'recent_tickets': rawRecent
            .whereType<Map>()
            .map((m) => ActiveTicket.fromJson(Map<String, dynamic>.from(m)))
            .toList(),
      };
      _ticketCache[idUser] = parsed;
      return parsed;
    }();

    _inFlightTicket[idUser] = future;
    try {
      return await future;
    } finally {
      _inFlightTicket.remove(idUser);
    }
  }

  Future<Map<String, dynamic>> getUserTransactions(
    String idUser, {
    String status = 'all',
  }) async {
    final res = await _get('/users/$idUser/transactions', {'status': status});
    final data = Map<String, dynamic>.from((res['data'] as Map?) ?? {});
    final rawList = (data['transactions'] as List?) ?? [];
    final parsed = {
      'summary': Map<String, dynamic>.from((data['summary'] as Map?) ?? {}),
      'transactions': rawList
          .whereType<Map>()
          .map((m) => ActiveTicket.fromJson(Map<String, dynamic>.from(m)))
          .toList(),
    };
    if (status == 'all') {
      _historyCache[idUser] = parsed;
    }
    return parsed;
  }

  Future<QrisChargeData> createTicketQris(String idLokasi, String idParkir) async {
    final res = await _post('/tickets/$idLokasi/$idParkir/qris', {});
    return QrisChargeData.fromJson(
      Map<String, dynamic>.from((res['data'] as Map?) ?? {}),
      res['midtrans_live'] == true,
      allowSandboxFallback: res['allow_sandbox_fallback'] == true,
    );
  }

  Future<bool> checkTicketQris({
    required String idLokasi,
    required String idParkir,
    required String orderId,
    required int amount,
    bool simulate = false,
  }) async {
    final res = await _post('/tickets/$idLokasi/$idParkir/qris/check', {
      'order_id': orderId,
      'amount': amount,
      'simulate': simulate,
    });
    if (res['paid'] == true) {
      _ticketCache.clear();
      _historyCache.clear();
    }
    return res['paid'] == true;
  }

  Future<List<VehicleItem>> getUserVehicles(String idUser) async {
    final res = await _get('/users/$idUser/vehicles');
    final list = (res['data'] as List?) ?? [];
    final parsed = list
        .whereType<Map>()
        .map((m) => VehicleItem.fromJson(Map<String, dynamic>.from(m)))
        .toList();
    _vehiclesCache[idUser] = parsed;
    return parsed;
  }

  Future<String> addOrJoinVehicle({
    required String idUser,
    required String platNomor,
    required String jenisKendaraan,
    String warna = '',
    String? kodeKeluarga,
  }) async {
    final res = await _post('/vehicles', {
      'id_user': idUser,
      'plat_nomor': platNomor.trim(),
      'jenis_kendaraan': jenisKendaraan,
      'warna': warna.trim(),
      if (kodeKeluarga != null && kodeKeluarga.trim().isNotEmpty)
        'kode_keluarga': kodeKeluarga.trim().toUpperCase(),
    });
    _vehiclesCache.remove(idUser);
    return (res['message'] ?? 'Vehicle saved.').toString();
  }

  Future<String> removeOrLeaveVehicle({
    required String idUser,
    required String platNomor,
    String? targetUserId,
  }) async {
    final res = await _post('/vehicles/remove', {
      'id_user': idUser,
      'plat_nomor': platNomor.trim(),
      if (targetUserId != null && targetUserId.trim().isNotEmpty)
        'target_user_id': targetUserId.trim(),
    });
    _vehiclesCache.remove(idUser);
    return (res['message'] ?? 'Vehicle access updated.').toString();
  }

  Future<Map<String, dynamic>> sendNfcBridgeTap(String uid) async {
    return _post('/nfc/tap', {
      'uid': uid.trim().toUpperCase(),
    });
  }

  Future<Map<String, dynamic>> nfcOpenShift(String kartuUidNfc) async {
    return _post('/shift/nfc-open', {
      'kartu_uid_nfc': kartuUidNfc.trim().toUpperCase(),
    });
  }
}
