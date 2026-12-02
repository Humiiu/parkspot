import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:nfc_manager/nfc_manager.dart';
import '../services/api_service.dart';
import '../theme/app_theme.dart';

/// Mode tersembunyi NFC Reader Bridge (dibuka via ketuk logo ParkSpot 5x di halaman Sign In).
/// Tidak terhubung ke akun/role user mana pun: murni memfungsikan HP sebagai pengganti alat
/// USB NFC Reader yang membaca UID kartu fisik lalu mengirimkannya ke Web Laptop.
class NfcBridgeScreen extends StatefulWidget {
  final Future<void> Function()? onOpenServerSettings;

  const NfcBridgeScreen({
    super.key,
    this.onOpenServerSettings,
  });

  @override
  State<NfcBridgeScreen> createState() => _NfcBridgeScreenState();
}

class _NfcBridgeScreenState extends State<NfcBridgeScreen> with WidgetsBindingObserver {
  final ApiService _api = ApiService();
  final _manualUidCtrl = TextEditingController();

  bool _nfcAvailable = false;
  bool _listening = false;
  bool _sending = false;

  String? _lastUid;
  DateTime? _lastTapAt;
  bool? _lastSuccess;
  String? _statusMessage;
  int _sentCount = 0;

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addObserver(this);
    WidgetsBinding.instance.addPostFrameCallback((_) {
      _initAndStartNfc();
    });
  }

  @override
  void dispose() {
    WidgetsBinding.instance.removeObserver(this);
    _stopNfc();
    _manualUidCtrl.dispose();
    super.dispose();
  }

  @override
  void didChangeAppLifecycleState(AppLifecycleState state) {
    if (state == AppLifecycleState.resumed) {
      Future<void>.delayed(const Duration(milliseconds: 350), () {
        if (mounted) _restartNfc();
      });
    } else if (state == AppLifecycleState.paused || state == AppLifecycleState.inactive) {
      _stopNfc();
    }
  }

  Future<void> _initAndStartNfc() async {
    try {
      final available = await NfcManager.instance.isAvailable();
      if (!mounted) return;
      setState(() => _nfcAvailable = available);
      if (available) {
        await _startNfcSession();
      } else {
        setState(() {
          _lastSuccess = false;
          _statusMessage = 'NFC is off or unavailable on this phone. Turn on NFC in Android Settings, then tap Restart Scanner.';
        });
      }
    } catch (e) {
      if (mounted) {
        setState(() {
          _nfcAvailable = false;
          _lastSuccess = false;
          _statusMessage = 'Could not check NFC hardware: $e';
        });
      }
    }
  }

  Future<void> _restartNfc() async {
    await _stopNfc();
    await _initAndStartNfc();
  }

  Future<void> _startNfcSession() async {
    if (_listening) return;
    try {
      await NfcManager.instance.startSession(
        pollingOptions: const {
          NfcPollingOption.iso14443,
          NfcPollingOption.iso15693,
          NfcPollingOption.iso18092,
        },
        onDiscovered: (NfcTag tag) async {
          final uid = _extractTagUid(tag);
          if (uid == null || uid.isEmpty) {
            if (mounted) {
              setState(() {
                _lastSuccess = false;
                _statusMessage = 'Card detected, but UID could not be read. Hold the card steady on the back sensor.';
              });
            }
            return;
          }
          await _sendUidToWeb(uid);
        },
      );
      if (mounted) {
        setState(() => _listening = true);
      }
    } catch (e) {
      if (mounted) {
        setState(() {
          _listening = false;
          _lastSuccess = false;
          _statusMessage = 'NFC reader paused ($e). Tap Restart Scanner.';
        });
      }
    }
  }

  Future<void> _stopNfc() async {
    try {
      await NfcManager.instance.stopSession();
    } catch (_) {}
    if (mounted) {
      setState(() => _listening = false);
    } else {
      _listening = false;
    }
  }

  String? _extractTagUid(NfcTag tag) {
    final data = tag.data;
    const keys = [
      'nfca',
      'isodep',
      'mifareclassic',
      'mifareultralight',
      'nfcb',
      'nfcf',
      'nfcv',
      'ndef',
      'ndefformatable',
    ];
    for (final k in keys) {
      final sub = data[k];
      final hex = _bytesToHex(sub);
      if (hex != null) return hex;
    }
    for (final val in data.values) {
      final hex = _bytesToHex(val);
      if (hex != null) return hex;
    }
    return null;
  }

  String? _bytesToHex(dynamic sub) {
    if (sub is Map && sub['identifier'] is List) {
      final bytes = (sub['identifier'] as List).whereType<int>().toList();
      if (bytes.isNotEmpty) {
        return bytes.map((b) => b.toRadixString(16).padLeft(2, '0')).join('').toUpperCase();
      }
    }
    return null;
  }

  Future<void> _sendUidToWeb(String uid) async {
    final cleanUid = uid.trim().toUpperCase();
    if (cleanUid.isEmpty || _sending) return;

    final now = DateTime.now();
    if (_lastUid == cleanUid &&
        _lastTapAt != null &&
        now.difference(_lastTapAt!) < const Duration(milliseconds: 1800)) {
      return;
    }

    HapticFeedback.heavyImpact();
    setState(() {
      _sending = true;
      _lastUid = cleanUid;
      _lastTapAt = now;
      _lastSuccess = null;
      _statusMessage = 'Sending UID $cleanUid to Web Laptop...';
    });

    try {
      final res = await _api.sendNfcBridgeTap(cleanUid);
      if (!mounted) return;
      setState(() {
        _sentCount += 1;
        _lastSuccess = true;
        _statusMessage = (res['message'] ?? 'UID $cleanUid sent to Web Laptop.').toString();
      });
    } on ApiException catch (e) {
      if (mounted) {
        setState(() {
          _lastSuccess = false;
          _statusMessage = e.message;
        });
      }
    } finally {
      if (mounted) setState(() => _sending = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final active = _nfcAvailable && _listening;
    return Scaffold(
      backgroundColor: AppColors.canvas,
      appBar: AppBar(
        toolbarHeight: 58,
        title: const Text(
          'NFC Reader Bridge',
          style: TextStyle(fontSize: 17, fontWeight: FontWeight.w700, color: AppColors.ink),
        ),
        actions: [
          if (widget.onOpenServerSettings != null)
            IconButton(
              tooltip: 'Server connection',
              onPressed: widget.onOpenServerSettings,
              icon: const Icon(Icons.tune_rounded, color: AppColors.ink2, size: 20),
            ),
          IconButton(
            tooltip: 'Restart NFC scanner',
            onPressed: _restartNfc,
            icon: const Icon(Icons.refresh_rounded, color: AppColors.brand, size: 21),
          ),
          const SizedBox(width: 4),
        ],
        bottom: PreferredSize(
          preferredSize: const Size.fromHeight(1),
          child: Container(height: 1, color: AppColors.line),
        ),
      ),
      body: ListView(
        padding: const EdgeInsets.fromLTRB(20, 24, 20, 32),
        children: [
          Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              const Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      'Wireless NFC Scanner',
                      style: TextStyle(fontSize: 21, fontWeight: FontWeight.w700, letterSpacing: -0.3),
                    ),
                    SizedBox(height: 3),
                    Text(
                      'Sends raw card UID directly to ParkSpot Web on your laptop.',
                      style: TextStyle(fontSize: 13, color: AppColors.ink2),
                    ),
                  ],
                ),
              ),
              const SizedBox(width: 12),
              Container(
                padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 5),
                decoration: BoxDecoration(
                  color: active ? AppColors.greenBg : AppColors.orangeBg,
                  borderRadius: BorderRadius.circular(99),
                  border: Border.all(
                    color: active ? AppColors.greenBorder : AppColors.orangeBorder,
                  ),
                ),
                child: Text(
                  active ? 'Scanning' : (_nfcAvailable ? 'Paused' : 'NFC Off'),
                  style: TextStyle(
                    fontSize: 11,
                    fontWeight: FontWeight.w700,
                    color: active ? AppColors.greenText : AppColors.orangeText,
                  ),
                ),
              ),
            ],
          ),
          const SizedBox(height: 28),

          Center(
            child: GestureDetector(
              onTap: _restartNfc,
              child: Container(
                width: 112,
                height: 112,
                decoration: BoxDecoration(
                  color: active ? AppColors.brandSoft : AppColors.orangeBg,
                  shape: BoxShape.circle,
                  border: Border.all(
                    color: active ? AppColors.brand : AppColors.orange,
                    width: 2.5,
                  ),
                ),
                child: _sending
                    ? const Padding(
                        padding: EdgeInsets.all(34),
                        child: CircularProgressIndicator(color: AppColors.brand, strokeWidth: 3),
                      )
                    : Icon(
                        Icons.nfc_rounded,
                        size: 52,
                        color: active ? AppColors.brand : AppColors.orange,
                      ),
              ),
            ),
          ),
          const SizedBox(height: 18),
          const Text(
            'Hold any NFC card against the back of this phone.\nWorks for Admin Card Registration, Open Shift, and Close Shift on the Web.',
            textAlign: TextAlign.center,
            style: TextStyle(fontSize: 13.5, color: AppColors.ink2, height: 1.45),
          ),
          const SizedBox(height: 14),
          Center(
            child: OutlinedButton.icon(
              onPressed: _restartNfc,
              icon: const Icon(Icons.refresh_rounded, size: 16),
              label: const Text('Restart NFC Scanner'),
              style: OutlinedButton.styleFrom(
                minimumSize: const Size(180, 38),
              ),
            ),
          ),

          if (_lastUid != null) ...[
            const SizedBox(height: 22),
            Container(
              padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 12),
              decoration: BoxDecoration(
                color: AppColors.surfaceSubtle,
                borderRadius: BorderRadius.circular(8),
                border: Border.all(color: AppColors.line),
              ),
              child: Row(
                children: [
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(
                          'Last Card UID (sent $_sentCount×)',
                          style: const TextStyle(fontSize: 11, color: AppColors.inkMuted),
                        ),
                        const SizedBox(height: 2),
                        Text(_lastUid!, style: AppTheme.mono(fontSize: 17, color: AppColors.brand)),
                      ],
                    ),
                  ),
                  OutlinedButton.icon(
                    style: OutlinedButton.styleFrom(
                      minimumSize: const Size(84, 34),
                      padding: const EdgeInsets.symmetric(horizontal: 10),
                    ),
                    onPressed: () {
                      Clipboard.setData(ClipboardData(text: _lastUid!));
                      ScaffoldMessenger.of(context).showSnackBar(
                        SnackBar(content: Text('Copied UID $_lastUid')),
                      );
                    },
                    icon: const Icon(Icons.copy_rounded, size: 14),
                    label: const Text('Copy'),
                  ),
                ],
              ),
            ),
          ],

          if (_statusMessage != null) ...[
            const SizedBox(height: 14),
            Container(
              width: double.infinity,
              padding: const EdgeInsets.all(14),
              decoration: BoxDecoration(
                color: _lastSuccess == true
                    ? AppColors.greenBg
                    : (_lastSuccess == false ? AppColors.redBg : AppColors.brandSoft),
                borderRadius: BorderRadius.circular(8),
                border: Border(
                  left: BorderSide(
                    color: _lastSuccess == true
                        ? AppColors.green
                        : (_lastSuccess == false ? AppColors.red : AppColors.brand),
                    width: 3.5,
                  ),
                ),
              ),
              child: Text(
                _statusMessage!,
                style: TextStyle(
                  fontSize: 13,
                  fontWeight: FontWeight.w600,
                  color: _lastSuccess == true
                      ? AppColors.greenText
                      : (_lastSuccess == false ? AppColors.redText : AppColors.brand),
                ),
              ),
            ),
          ],

          const SizedBox(height: 28),
          const Divider(height: 1, color: AppColors.line),
          const SizedBox(height: 20),

          const Text(
            'Manual UID test',
            style: TextStyle(fontSize: 13, fontWeight: FontWeight.w700, color: AppColors.ink2),
          ),
          const SizedBox(height: 8),
          Row(
            children: [
              Expanded(
                child: TextField(
                  controller: _manualUidCtrl,
                  textCapitalization: TextCapitalization.characters,
                  style: AppTheme.mono(fontSize: 14),
                  decoration: const InputDecoration(hintText: 'Enter UID to send to Web'),
                ),
              ),
              const SizedBox(width: 8),
              SizedBox(
                width: 92,
                child: ElevatedButton(
                  onPressed: _sending ? null : () => _sendUidToWeb(_manualUidCtrl.text),
                  child: const Text('Send'),
                ),
              ),
            ],
          ),
        ],
      ),
    );
  }
}
