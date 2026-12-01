import 'dart:async';
import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:qr_flutter/qr_flutter.dart';
import '../models/parkspot_models.dart';
import '../services/api_service.dart';
import '../services/firebase_service.dart';
import '../theme/app_theme.dart';

class TicketScreen extends StatefulWidget {
  final MemberUser user;
  final VoidCallback onBookNow;

  const TicketScreen({
    super.key,
    required this.user,
    required this.onBookNow,
  });

  @override
  State<TicketScreen> createState() => _TicketScreenState();
}

class _TicketScreenState extends State<TicketScreen> {
  final ApiService _api = ApiService();
  final FlutterFirebaseService _fb = FlutterFirebaseService();

  bool _loading = true;
  bool _busy = false;
  String? _error;

  ActiveTicket? _ticket;
  List<ActiveTicket> _recent = [];
  String? _lastStreamSignature;

  @override
  void initState() {
    super.initState();
    _loadTicket();
  }

  Future<void> _loadTicket({bool silent = false}) async {
    if (!silent) {
      setState(() {
        _loading = true;
        _error = null;
      });
    }
    try {
      final data = await _api.getActiveTicket(widget.user.idUser);
      if (!mounted) return;
      final active = data['active_ticket'] as ActiveTicket?;
      setState(() {
        _ticket = active;
        _recent = (data['recent_tickets'] as List<ActiveTicket>?) ?? [];
        if (active != null) {
          _lastStreamSignature =
              '${active.statusParkir}|${active.idSlot}|${active.statusBayar}|${active.nominalBayarQris}|${active.relocatedFrom}';
        } else {
          _lastStreamSignature = null;
        }
      });
    } on ApiException catch (e) {
      if (mounted) setState(() => _error = e.message);
    } finally {
      if (mounted && !silent) setState(() => _loading = false);
    }
  }

  Future<void> _openQrisSheet(ActiveTicket ticket) async {
    setState(() => _busy = true);
    try {
      final charge = await _api.createTicketQris(ticket.idLokasi, ticket.idParkir);
      if (!mounted) return;
      setState(() => _busy = false);

      final paid = await showModalBottomSheet<bool>(
        context: context,
        isScrollControlled: true,
        backgroundColor: AppColors.surface,
        shape: const RoundedRectangleBorder(
          borderRadius: BorderRadius.vertical(top: Radius.circular(16)),
        ),
        builder: (ctx) => _QrisPaymentSheet(
          api: _api,
          ticket: ticket,
          initialCharge: charge,
        ),
      );

      if (paid == true) {
        await _loadTicket();
      }
    } on ApiException catch (e) {
      if (mounted) {
        setState(() => _busy = false);
        ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(e.message)));
      }
    }
  }

  Future<void> _confirmCancel(ActiveTicket ticket) async {
    final yes = await showDialog<bool>(
      context: context,
      builder: (ctx) => AlertDialog(
        backgroundColor: AppColors.surface,
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
        title: const Text('Cancel booking?', style: TextStyle(fontSize: 17, fontWeight: FontWeight.w700)),
        content: Text(
          'Cancel booking ${ticket.idParkir} for Slot ${ticket.kodeSlot}? The slot will be released immediately.',
          style: const TextStyle(fontSize: 14, color: AppColors.ink2),
        ),
        actions: [
          TextButton(onPressed: () => Navigator.pop(ctx, false), child: const Text('Keep')),
          ElevatedButton(
            style: ElevatedButton.styleFrom(
              backgroundColor: AppColors.red,
              minimumSize: const Size(124, 40),
            ),
            onPressed: () => Navigator.pop(ctx, true),
            child: const Text('Cancel booking'),
          ),
        ],
      ),
    );
    if (yes != true) return;

    setState(() => _busy = true);
    try {
      await _api.cancelBooking(
        idLokasi: ticket.idLokasi,
        idParkir: ticket.idParkir,
        idUser: widget.user.idUser,
      );
      await _loadTicket();
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(content: Text('Booking cancelled.')),
        );
      }
    } on ApiException catch (e) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(e.message)));
      }
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    if (_loading && _ticket == null) {
      return const Center(child: CircularProgressIndicator(color: AppColors.brand));
    }

    return RefreshIndicator(
      color: AppColors.brand,
      onRefresh: () => _loadTicket(),
      child: ListView(
        padding: const EdgeInsets.fromLTRB(20, 20, 20, 28),
        children: [
          if (_error != null) ...[
            InlineAlert(message: _error!),
            const SizedBox(height: 16),
          ],

          if (_ticket == null)
            _buildEmptyState()
          else
            StreamBuilder<Map<String, dynamic>?>(
              stream: _fb.streamTicket(_ticket!.idLokasi, _ticket!.idParkir),
              builder: (context, snapshot) {
                final live = snapshot.data;
                if (live != null) {
                  final sig =
                      '${live['status_parkir'] ?? ''}|${live['id_slot'] ?? ''}|${live['status_bayar'] ?? ''}|${live['nominal_bayar_qris'] ?? 0}|${live['relocated_from'] ?? ''}';
                  if (_lastStreamSignature != null && sig != _lastStreamSignature) {
                    _lastStreamSignature = sig;
                    WidgetsBinding.instance.addPostFrameCallback((_) {
                      if (mounted) _loadTicket(silent: true);
                    });
                  }
                }
                return _buildDigitalPass(_ticket!);
              },
            ),

          if (_recent.isNotEmpty) ...[
            const SizedBox(height: 28),
            const Text(
              'Recent history',
              style: TextStyle(fontSize: 13, fontWeight: FontWeight.w700, color: AppColors.ink2),
            ),
            const SizedBox(height: 8),
            const Divider(height: 1, color: AppColors.line),
            ..._recent.map(_buildHistoryRow),
          ],
        ],
      ),
    );
  }

  Widget _buildEmptyState() {
    return Padding(
      padding: const EdgeInsets.symmetric(vertical: 36),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          const Text(
            'No active ticket',
            style: TextStyle(fontSize: 22, fontWeight: FontWeight.w700, letterSpacing: -0.3),
          ),
          const SizedBox(height: 6),
          const Text(
            'Reserve a parking slot from Home to get your entry QR code and track live parking charges here.',
            style: TextStyle(fontSize: 14, color: AppColors.ink2, height: 1.45),
          ),
          const SizedBox(height: 20),
          ElevatedButton(
            onPressed: widget.onBookNow,
            child: const Text('Browse parking locations'),
          ),
        ],
      ),
    );
  }

  /// Digital Parking Pass — matches guest/ticket.blade.php (B1 v2) & C4 v2 directly
  Widget _buildDigitalPass(ActiveTicket t) {
    final isParked = t.isParked;
    final due = t.remainingDue;
    final vehicleLabel = t.jenisKendaraan == 'motor' ? 'Motorcycle' : 'Car';

    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        // Top status header
        Row(
          mainAxisAlignment: MainAxisAlignment.spaceBetween,
          children: [
            Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  t.namaLokasi,
                  style: const TextStyle(fontSize: 16, fontWeight: FontWeight.w700, color: AppColors.ink),
                ),
                const SizedBox(height: 2),
                Text(t.idParkir, style: AppTheme.mono(fontSize: 12, fontWeight: FontWeight.w500, color: AppColors.inkMuted)),
              ],
            ),
            Container(
              padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 5),
              decoration: BoxDecoration(
                color: isParked ? AppColors.greenBg : AppColors.orangeBg,
                borderRadius: BorderRadius.circular(99),
                border: Border.all(color: isParked ? AppColors.greenBorder : AppColors.orangeBorder),
              ),
              child: Row(
                mainAxisSize: MainAxisSize.min,
                children: [
                  Container(
                    width: 6,
                    height: 6,
                    decoration: BoxDecoration(
                      color: isParked ? AppColors.green : AppColors.orange,
                      shape: BoxShape.circle,
                    ),
                  ),
                  const SizedBox(width: 6),
                  Text(
                    isParked ? 'Parked' : 'Booked',
                    style: TextStyle(
                      fontSize: 11,
                      fontWeight: FontWeight.w700,
                      color: isParked ? AppColors.greenText : AppColors.orangeText,
                    ),
                  ),
                ],
              ),
            ),
          ],
        ),
        const SizedBox(height: 16),

        // Relocation Banner (UJI-12)
        if (t.isRelocated) ...[
          InlineAlert(
            isError: false,
            message:
                'Moved from Slot ${t.relocatedFrom} to Slot ${t.kodeSlot} automatically at no extra charge because the previous vehicle overstayed.',
          ),
          const SizedBox(height: 14),
        ],

        // Hero Plate + Navy Slot Block (exact B1 v2 / C4 v2 geometry)
        Container(
          padding: const EdgeInsets.all(18),
          decoration: BoxDecoration(
            color: AppColors.surfaceSubtle,
            borderRadius: BorderRadius.circular(10),
            border: Border.all(color: AppColors.line),
          ),
          child: Row(
            children: [
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    const Text('License plate', style: TextStyle(fontSize: 11, fontWeight: FontWeight.w600, color: AppColors.inkMuted)),
                    const SizedBox(height: 4),
                    Text(t.platFormatted, style: AppTheme.mono(fontSize: 23, letterSpacing: -0.5)),
                    const SizedBox(height: 4),
                    Text('$vehicleLabel · Member', style: const TextStyle(fontSize: 12, color: AppColors.ink2)),
                  ],
                ),
              ),
              const SizedBox(width: 12),
              Container(
                padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 10),
                decoration: BoxDecoration(
                  color: AppColors.brand,
                  borderRadius: BorderRadius.circular(8),
                ),
                child: Column(
                  children: [
                    const Text('Slot', style: TextStyle(fontSize: 10, color: Colors.white70, fontWeight: FontWeight.w600)),
                    Text(t.kodeSlot, style: AppTheme.mono(fontSize: 22, color: Colors.white)),
                  ],
                ),
              ),
            ],
          ),
        ),
        const SizedBox(height: 12),

        // 2x2 structured info cells (Label -> Value)
        Row(
          children: [
            Expanded(child: _infoCell('Zone', t.namaZona.isNotEmpty ? t.namaZona : '-')),
            const SizedBox(width: 10),
            Expanded(
              child: _infoCell(
                isParked ? 'Check-in time' : 'Arrival window',
                isParked
                    ? Formatters.timeWib(t.waktuMasuk)
                    : '${Formatters.timeWib(t.waktuBookingMulai).replaceAll(' WIB', '')} - ${Formatters.timeWib(t.waktuBookingSelesai)}',
                mono: true,
              ),
            ),
          ],
        ),
        const SizedBox(height: 10),
        Row(
          children: [
            Expanded(
              child: _infoCell(
                isParked ? 'Duration' : 'Arrival deadline',
                isParked ? '${t.bill?.durasiJam ?? 1} hr(s)' : 'Within 15 min',
                mono: isParked,
              ),
            ),
            const SizedBox(width: 10),
            Expanded(
              child: _infoCell(
                'Payment',
                due == 0 ? 'Paid via QRIS' : 'Due ${Formatters.rupiah(due)}',
                valueColor: due == 0 ? AppColors.greenText : AppColors.orangeText,
              ),
            ),
          ],
        ),
        const SizedBox(height: 18),

        // Gate QR code
        Center(
          child: Container(
            padding: const EdgeInsets.all(14),
            decoration: BoxDecoration(
              color: Colors.white,
              borderRadius: BorderRadius.circular(10),
              border: Border.all(color: AppColors.line),
            ),
            child: QrImageView(
              data: t.idParkir,
              version: QrVersions.auto,
              size: 168,
              backgroundColor: Colors.white,
            ),
          ),
        ),
        const SizedBox(height: 8),
        Text(
          isParked ? 'Show this QR code to staff at the exit gate' : 'Show this QR code to staff at the entry gate',
          textAlign: TextAlign.center,
          style: const TextStyle(fontSize: 12, color: AppColors.ink2),
        ),
        const SizedBox(height: 18),

        // Soft Navy Bill Summary box (matches guest/ticket.blade.php)
        Container(
          padding: const EdgeInsets.all(16),
          decoration: BoxDecoration(
            color: AppColors.brandSoft.withValues(alpha: 0.7),
            borderRadius: BorderRadius.circular(10),
            border: Border.all(color: AppColors.brand.withValues(alpha: 0.16)),
          ),
          child: Column(
            children: [
              _billRow(
                isParked ? 'Parking fee' : 'Booking fee (1st hour)',
                Formatters.rupiah(t.bill?.biayaDasar ?? t.biayaTotal),
              ),
              if ((t.bill?.dendaOverstay ?? 0) > 0)
                _billRow('Overstay fine', Formatters.rupiah(t.bill!.dendaOverstay), valueColor: AppColors.redText),
              if ((t.bill?.nominalBayarQris ?? t.nominalBayarQris) > 0)
                _billRow(
                  'Paid (QRIS)',
                  '-${Formatters.rupiah(t.bill?.nominalBayarQris ?? t.nominalBayarQris)}',
                  valueColor: AppColors.greenText,
                ),
              const SizedBox(height: 4),
              Divider(height: 16, color: AppColors.brand.withValues(alpha: 0.16)),
              Row(
                mainAxisAlignment: MainAxisAlignment.spaceBetween,
                crossAxisAlignment: CrossAxisAlignment.baseline,
                textBaseline: TextBaseline.alphabetic,
                children: [
                  Text(
                    due == 0 ? 'Paid in full' : (isParked ? 'Remaining balance' : 'Amount due'),
                    style: const TextStyle(fontSize: 13, fontWeight: FontWeight.w700, color: AppColors.brand),
                  ),
                  Text(
                    Formatters.rupiah(due),
                    style: AppTheme.mono(
                      fontSize: 22,
                      color: due == 0 ? AppColors.greenText : AppColors.brand,
                    ),
                  ),
                ],
              ),
            ],
          ),
        ),
        const SizedBox(height: 16),

        if (due > 0)
          ElevatedButton(
            onPressed: _busy ? null : () => _openQrisSheet(t),
            child: Text(isParked ? 'Pay Balance via QRIS' : 'Pay Booking via QRIS'),
          )
        else
          Container(
            padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 12),
            decoration: BoxDecoration(
              color: AppColors.greenBg,
              borderRadius: BorderRadius.circular(8),
              border: Border.all(color: AppColors.greenBorder),
            ),
            child: Text(
              isParked
                  ? 'Paid in full. Show the QR code above at the exit gate.'
                  : 'Booking fee paid. Arrive within 15 minutes of your scheduled time.',
              style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w600, color: AppColors.greenText),
            ),
          ),

        if (t.isBooked) ...[
          const SizedBox(height: 10),
          OutlinedButton(
            style: OutlinedButton.styleFrom(
              foregroundColor: AppColors.red,
              side: const BorderSide(color: AppColors.redBorder),
            ),
            onPressed: _busy ? null : () => _confirmCancel(t),
            child: const Text('Cancel Booking'),
          ),
        ],
      ],
    );
  }

  Widget _infoCell(String label, String value, {bool mono = false, Color? valueColor}) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 10),
      decoration: BoxDecoration(
        borderRadius: BorderRadius.circular(8),
        border: Border.all(color: AppColors.line),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(label, style: const TextStyle(fontSize: 11, color: AppColors.inkMuted)),
          const SizedBox(height: 3),
          Text(
            value,
            maxLines: 1,
            overflow: TextOverflow.ellipsis,
            style: mono
                ? AppTheme.mono(fontSize: 13, fontWeight: FontWeight.w600, color: valueColor ?? AppColors.ink)
                : TextStyle(fontSize: 13, fontWeight: FontWeight.w600, color: valueColor ?? AppColors.ink),
          ),
        ],
      ),
    );
  }

  Widget _billRow(String label, String value, {Color? valueColor}) {
    return Padding(
      padding: const EdgeInsets.only(bottom: 6),
      child: Row(
        mainAxisAlignment: MainAxisAlignment.spaceBetween,
        children: [
          Text(label, style: const TextStyle(fontSize: 12, color: AppColors.ink2)),
          Text(value, style: AppTheme.mono(fontSize: 12, fontWeight: FontWeight.w600, color: valueColor ?? AppColors.ink)),
        ],
      ),
    );
  }

  Widget _buildHistoryRow(ActiveTicket h) {
    final completed = h.statusParkir == 'selesai';
    return Column(
      children: [
        Padding(
          padding: const EdgeInsets.symmetric(vertical: 12),
          child: Row(
            children: [
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(h.namaLokasi, style: const TextStyle(fontSize: 14, fontWeight: FontWeight.w600)),
                    const SizedBox(height: 2),
                    Text(
                      '${h.platFormatted}  Slot ${h.kodeSlot}',
                      style: AppTheme.mono(fontSize: 11, fontWeight: FontWeight.w500, color: AppColors.ink2),
                    ),
                  ],
                ),
              ),
              Column(
                crossAxisAlignment: CrossAxisAlignment.end,
                children: [
                  Text(
                    completed ? Formatters.rupiah(h.biayaTotal) : '-',
                    style: AppTheme.mono(fontSize: 13, color: completed ? AppColors.ink : AppColors.inkMuted),
                  ),
                  const SizedBox(height: 2),
                  Text(
                    completed ? 'Completed' : 'Cancelled',
                    style: TextStyle(
                      fontSize: 11,
                      fontWeight: FontWeight.w600,
                      color: completed ? AppColors.greenText : AppColors.inkMuted,
                    ),
                  ),
                ],
              ),
            ],
          ),
        ),
        const Divider(height: 1, color: AppColors.line),
      ],
    );
  }
}

class _QrisPaymentSheet extends StatefulWidget {
  final ApiService api;
  final ActiveTicket ticket;
  final QrisChargeData initialCharge;

  const _QrisPaymentSheet({
    required this.api,
    required this.ticket,
    required this.initialCharge,
  });

  @override
  State<_QrisPaymentSheet> createState() => _QrisPaymentSheetState();
}

class _QrisPaymentSheetState extends State<_QrisPaymentSheet> {
  late QrisChargeData _charge;
  Timer? _pollTimer;
  bool _checking = false;
  bool _paidSuccess = false;
  String? _statusMsg;

  @override
  void initState() {
    super.initState();
    _charge = widget.initialCharge;
    _startAutoPoll();
  }

  @override
  void dispose() {
    _pollTimer?.cancel();
    super.dispose();
  }

  void _startAutoPoll() {
    _pollTimer?.cancel();
    _pollTimer = Timer.periodic(const Duration(seconds: 3), (_) {
      if (!_checking && !_paidSuccess && mounted) {
        _check(simulate: false, silent: true);
      }
    });
  }

  Future<void> _onPaymentConfirmed() async {
    _pollTimer?.cancel();
    HapticFeedback.heavyImpact();
    if (!mounted) return;
    setState(() {
      _paidSuccess = true;
      _checking = false;
      _statusMsg = null;
    });
    await Future.delayed(const Duration(milliseconds: 1600));
    if (mounted) {
      Navigator.pop(context, true);
    }
  }

  Future<void> _check({bool simulate = false, bool silent = false}) async {
    if (_checking || _paidSuccess) return;
    if (!silent) {
      setState(() {
        _checking = true;
        _statusMsg = null;
      });
    } else {
      _checking = true;
    }

    try {
      final paid = await widget.api.checkTicketQris(
        idLokasi: widget.ticket.idLokasi,
        idParkir: widget.ticket.idParkir,
        orderId: _charge.orderId,
        amount: _charge.grossAmount,
        simulate: simulate,
      );
      if (!mounted) return;
      if (paid) {
        await _onPaymentConfirmed();
      } else if (!silent) {
        setState(() => _statusMsg = 'Still waiting for Midtrans settlement.');
      }
    } on ApiException catch (e) {
      if (mounted && !silent) setState(() => _statusMsg = e.message);
    } catch (_) {
    } finally {
      if (mounted && !_paidSuccess) {
        if (!silent) {
          setState(() => _checking = false);
        } else {
          _checking = false;
        }
      }
    }
  }

  Future<void> _regenerate() async {
    _pollTimer?.cancel();
    setState(() {
      _checking = true;
      _statusMsg = null;
    });
    try {
      final fresh = await widget.api.createTicketQris(widget.ticket.idLokasi, widget.ticket.idParkir);
      if (mounted) {
        setState(() => _charge = fresh);
        _startAutoPoll();
      }
    } on ApiException catch (e) {
      if (mounted) setState(() => _statusMsg = e.message);
    } finally {
      if (mounted) setState(() => _checking = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    if (_paidSuccess) {
      return SafeArea(
        child: Padding(
          padding: const EdgeInsets.fromLTRB(24, 34, 24, 38),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              Container(
                width: 76,
                height: 76,
                decoration: BoxDecoration(
                  color: AppColors.greenBg,
                  shape: BoxShape.circle,
                  border: Border.all(color: AppColors.greenBorder, width: 2),
                ),
                child: const Icon(Icons.check_rounded, size: 42, color: AppColors.green),
              ),
              const SizedBox(height: 16),
              const Text('Payment Successful!', style: TextStyle(fontSize: 20, fontWeight: FontWeight.w700)),
              const SizedBox(height: 6),
              Text(Formatters.rupiah(_charge.grossAmount), style: AppTheme.mono(fontSize: 22, color: AppColors.greenText)),
              const SizedBox(height: 6),
              const Text(
                'Your ticket has been updated automatically.',
                style: TextStyle(fontSize: 13, color: AppColors.ink2),
              ),
            ],
          ),
        ),
      );
    }

    final hasSimulatorUrl = _charge.qrUrl != null && _charge.qrUrl!.isNotEmpty;

    return SafeArea(
      child: Padding(
        padding: const EdgeInsets.fromLTRB(20, 14, 20, 22),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            Center(
              child: Container(
                width: 36,
                height: 4,
                decoration: BoxDecoration(color: AppColors.lineStrong, borderRadius: BorderRadius.circular(99)),
              ),
            ),
            const SizedBox(height: 16),
            const Text('QRIS Payment', textAlign: TextAlign.center, style: TextStyle(fontSize: 16, fontWeight: FontWeight.w700)),
            const SizedBox(height: 4),
            Text(
              Formatters.rupiah(_charge.grossAmount),
              textAlign: TextAlign.center,
              style: AppTheme.mono(fontSize: 26, color: AppColors.brand),
            ),
            const SizedBox(height: 8),
            const Row(
              mainAxisAlignment: MainAxisAlignment.center,
              children: [
                SizedBox(
                  width: 11,
                  height: 11,
                  child: CircularProgressIndicator(strokeWidth: 1.8, color: AppColors.green),
                ),
                SizedBox(width: 7),
                Text(
                  'Waiting for payment · Auto-checking',
                  style: TextStyle(fontSize: 12, fontWeight: FontWeight.w600, color: AppColors.ink2),
                ),
              ],
            ),
            const SizedBox(height: 16),
            Center(
              child: Container(
                padding: const EdgeInsets.all(14),
                decoration: BoxDecoration(
                  color: Colors.white,
                  borderRadius: BorderRadius.circular(10),
                  border: Border.all(color: AppColors.line),
                ),
                child: QrImageView(
                  data: _charge.qrString,
                  version: QrVersions.auto,
                  size: 184,
                  backgroundColor: Colors.white,
                ),
              ),
            ),
            const SizedBox(height: 8),
            Text(
              'Order ${_charge.orderId}',
              textAlign: TextAlign.center,
              style: AppTheme.mono(fontSize: 11, fontWeight: FontWeight.w500, color: AppColors.inkMuted),
            ),
            if (hasSimulatorUrl) ...[
              const SizedBox(height: 12),
              OutlinedButton.icon(
                style: OutlinedButton.styleFrom(minimumSize: const Size.fromHeight(40)),
                onPressed: () {
                  Clipboard.setData(ClipboardData(text: _charge.qrUrl!));
                  ScaffoldMessenger.of(context).showSnackBar(
                    const SnackBar(
                      content: Text('Copied QR Image URL — paste in Midtrans Simulator v2.'),
                      duration: Duration(seconds: 3),
                    ),
                  );
                },
                icon: const Icon(Icons.copy_rounded, size: 15),
                label: const Text('Copy QR Image URL (Midtrans Simulator)'),
              ),
            ],
            if (_statusMsg != null) ...[
              const SizedBox(height: 10),
              InlineAlert(message: _statusMsg!, isError: false),
            ],
            const SizedBox(height: 12),
            Row(
              children: [
                Expanded(
                  child: OutlinedButton(
                    onPressed: _checking ? null : _regenerate,
                    child: const Text('New QR'),
                  ),
                ),
                const SizedBox(width: 8),
                Expanded(
                  child: ElevatedButton(
                    onPressed: _checking ? null : () => _check(simulate: false),
                    child: Text(_checking ? 'Checking...' : 'Check Status'),
                  ),
                ),
              ],
            ),
            const SizedBox(height: 4),
            TextButton(
              onPressed: _checking ? null : () => _check(simulate: true),
              child: const Text(
                'Confirm Payment (Sandbox Fallback)',
                style: TextStyle(fontSize: 12, color: AppColors.inkMuted, fontWeight: FontWeight.w600),
              ),
            ),
          ],
        ),
      ),
    );
  }
}
