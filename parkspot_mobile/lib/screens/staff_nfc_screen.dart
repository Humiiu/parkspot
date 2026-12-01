import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:nfc_manager/nfc_manager.dart';
import '../models/parkspot_models.dart';
import '../services/api_service.dart';
import '../theme/app_theme.dart';

/// Mode khusus ketika akun role `petugas` login di HP Android (Samsung A54).
/// Membaca UID hardware mentah (NfcA / MifareClassic / MifareUltralight / IsoDep / Ndef)
/// dari kartu identitas sekolah / kartu NFC untuk membuka shift di Web Pos Laptop secara otomatis.
class StaffNfcScreen extends StatefulWidget {
  final MemberUser staffUser;
  final VoidCallback onSignOut;

  const StaffNfcScreen({
    super.key,
    required this.staffUser,
    required this.onSignOut,
  });

  @override
  State<StaffNfcScreen> createState() => _StaffNfcScreenState();
}

class _StaffNfcScreenState extends State<StaffNfcScreen> {
  final ApiService _api = ApiService();
  final _manualUidCtrl = TextEditingController();

  bool _nfcAvailable = false;
  bool _listening = false;
  bool _processing = false;

  String? _lastUid;
  bool? _lastSuccess;
  String? _statusMessage;
  String? _activeShiftInfo;

  @override
  void initState() {
    super.initState();
    _initNfc();
  }

  @override
  void dispose() {
    _stopNfc();
    _manualUidCtrl.dispose();
    super.dispose();
  }

  Future<void> _initNfc() async {
    try {
      final available = await NfcManager.instance.isAvailable();
      if (!mounted) return;
      setState(() => _nfcAvailable = available);
      if (available) {
        await _startNfcSession();
      }
    } catch (_) {
      if (mounted) setState(() => _nfcAvailable = false);
    }
  }

  Future<void> _startNfcSession() async {
    if (_listening) return;
    try {
      setState(() => _listening = true);
      await NfcManager.instance.startSession(
        onDiscovered: (NfcTag tag) async {
          final uid = _extractTagUid(tag);
          if (uid == null || uid.isEmpty) {
            if (mounted) {
              setState(() {
                _lastSuccess = false;
                _statusMessage = 'Card detected, but UID could not be read. Hold the card steady.';
              });
            }
            return;
          }
          await _submitUid(uid);
        },
      );
    } catch (e) {
      if (mounted) {
        setState(() {
          _listening = false;
          _statusMessage = 'Could not start NFC reader: $e';
        });
      }
    }
  }

  Future<void> _stopNfc() async {
    if (!_listening) return;
    try {
      await NfcManager.instance.stopSession();
    } catch (_) {}
    _listening = false;
  }

  String? _extractTagUid(NfcTag tag) {
    final data = tag.data;
    const keys = [
      'nfca',
      'mifareclassic',
      'mifareultralight',
      'isodep',
      'nfcb',
      'nfcf',
      'nfcv',
      'ndef',
    ];
    for (final k in keys) {
      final sub = data[k];
      if (sub is Map && sub['identifier'] is List) {
        final bytes = (sub['identifier'] as List).whereType<int>().toList();
        if (bytes.isNotEmpty) {
          return bytes
              .map((b) => b.toRadixString(16).padLeft(2, '0'))
              .join('')
              .toUpperCase();
        }
      }
    }
    return null;
  }

  Future<void> _submitUid(String uid) async {
    if (_processing) return;
    final cleanUid = uid.trim().toUpperCase();
    if (cleanUid.isEmpty) return;

    HapticFeedback.mediumImpact();
    setState(() {
      _processing = true;
      _lastUid = cleanUid;
      _lastSuccess = null;
      _statusMessage = 'Verifying card UID $cleanUid...';
      _activeShiftInfo = null;
    });

    try {
      final res = await _api.nfcOpenShift(cleanUid);
      if (!mounted) return;
      final staffName = (res['staff_name'] ?? widget.staffUser.namaLengkap).toString();
      final locName = (res['location_name'] ?? widget.staffUser.assignedIdLokasi).toString();
      final msg = (res['message'] ?? 'Shift opened.').toString();

      setState(() {
        _lastSuccess = true;
        _statusMessage = '$msg Gate POS on your laptop will unlock automatically.';
        _activeShiftInfo = '$staffName  $locName';
      });
    } on ApiException catch (e) {
      if (mounted) {
        setState(() {
          _lastSuccess = false;
          _statusMessage = e.message;
        });
      }
    } finally {
      if (mounted) setState(() => _processing = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: AppColors.canvas,
      appBar: AppBar(
        toolbarHeight: 58,
        titleSpacing: 20,
        title: const ParkSpotLogo(markHeight: 25, fontSize: 18),
        actions: [
          TextButton(
            onPressed: widget.onSignOut,
            child: const Text('Sign Out', style: TextStyle(color: AppColors.ink2, fontWeight: FontWeight.w600)),
          ),
          const SizedBox(width: 8),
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
              Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  const Text(
                    'Staff NFC check-in',
                    style: TextStyle(fontSize: 22, fontWeight: FontWeight.w700, letterSpacing: -0.3),
                  ),
                  const SizedBox(height: 2),
                  Text(widget.staffUser.namaLengkap, style: const TextStyle(fontSize: 13, color: AppColors.ink2)),
                ],
              ),
              Container(
                padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 5),
                decoration: BoxDecoration(
                  color: _nfcAvailable ? AppColors.greenBg : AppColors.orangeBg,
                  borderRadius: BorderRadius.circular(99),
                  border: Border.all(
                    color: _nfcAvailable ? AppColors.greenBorder : AppColors.orangeBorder,
                  ),
                ),
                child: Text(
                  _nfcAvailable ? 'NFC Ready' : 'No NFC',
                  style: TextStyle(
                    fontSize: 11,
                    fontWeight: FontWeight.w700,
                    color: _nfcAvailable ? AppColors.greenText : AppColors.orangeText,
                  ),
                ),
              ),
            ],
          ),
          const SizedBox(height: 28),

          Center(
            child: Container(
              width: 104,
              height: 104,
              decoration: BoxDecoration(
                color: AppColors.brandSoft,
                shape: BoxShape.circle,
                border: Border.all(color: AppColors.brand, width: 2),
              ),
              child: _processing
                  ? const Padding(
                      padding: EdgeInsets.all(32),
                      child: CircularProgressIndicator(color: AppColors.brand, strokeWidth: 3),
                    )
                  : const Icon(Icons.nfc_rounded, size: 48, color: AppColors.brand),
            ),
          ),
          const SizedBox(height: 18),
          const Text(
            'Hold your staff ID card against the back of this phone to open your Gate POS shift.',
            textAlign: TextAlign.center,
            style: TextStyle(fontSize: 14, color: AppColors.ink2, height: 1.45),
          ),

          if (_lastUid != null) ...[
            const SizedBox(height: 20),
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
                        const Text('Scanned UID', style: TextStyle(fontSize: 11, color: AppColors.inkMuted)),
                        const SizedBox(height: 2),
                        Text(_lastUid!, style: AppTheme.mono(fontSize: 16, color: AppColors.brand)),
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
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  if (_activeShiftInfo != null) ...[
                    Text(
                      _activeShiftInfo!,
                      style: const TextStyle(fontSize: 13, fontWeight: FontWeight.w700, color: AppColors.greenText),
                    ),
                    const SizedBox(height: 3),
                  ],
                  Text(
                    _statusMessage!,
                    style: TextStyle(
                      fontSize: 13,
                      fontWeight: FontWeight.w500,
                      color: _lastSuccess == true
                          ? AppColors.greenText
                          : (_lastSuccess == false ? AppColors.redText : AppColors.brand),
                    ),
                  ),
                ],
              ),
            ),
          ],

          const SizedBox(height: 28),
          const Divider(height: 1, color: AppColors.line),
          const SizedBox(height: 20),

          const Text(
            'Manual UID fallback',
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
                  decoration: const InputDecoration(hintText: 'Enter NFC card UID'),
                ),
              ),
              const SizedBox(width: 8),
              SizedBox(
                width: 92,
                child: ElevatedButton(
                  onPressed: _processing ? null : () => _submitUid(_manualUidCtrl.text),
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
