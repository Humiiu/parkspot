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
  final Listenable? refreshSignal;

  const TicketScreen({
    super.key,
    required this.user,
    required this.onBookNow,
    this.refreshSignal,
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
  Stream<Map<String, dynamic>?>? _ticketStream;
  String? _ticketStreamKey;

  void _ensureTicketStream(ActiveTicket? active) {
    if (active == null) {
      _ticketStream = null;
      _ticketStreamKey = null;
      return;
    }
    final key = '${active.idLokasi}/${active.idParkir}';
    if (_ticketStreamKey != key || _ticketStream == null) {
      _ticketStreamKey = key;
      _ticketStream = _fb.streamTicket(active.idLokasi, active.idParkir);
    }
  }

  @override
  void initState() {
    super.initState();
    widget.refreshSignal?.addListener(_onSilentRefresh);
    final cached = _api.peekActiveTicket(widget.user.idUser);
    if (cached != null) {
      final active = cached['active_ticket'] as ActiveTicket?;
      _ticket = active;
      _recent = (cached['recent_tickets'] as List<ActiveTicket>?) ?? [];
      _lastStreamSignature = active != null
          ? '${active.statusParkir}|${active.idSlot}|${active.statusBayar}|${active.nominalBayarQris}|${active.relocatedFrom}'
          : null;
      _ensureTicketStream(active);
      _loading = false;
      _loadTicket(silent: true);
    } else {
      _loadTicket();
    }
  }

  @override
  void dispose() {
    widget.refreshSignal?.removeListener(_onSilentRefresh);
    super.dispose();
  }

  void _onSilentRefresh() {
    _loadTicket(silent: !_loading);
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
          _lastStreamSignature = '${active.statusParkir}|${active.idSlot}|${active.statusBayar}|${active.nominalBayarQris}|${active.relocatedFrom}';
        } else {
          _lastStreamSignature = null;
        }
        _ensureTicketStream(active);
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
        if (mounted) {
          ScaffoldMessenger.of(context).showSnackBar(
            const SnackBar(content: Text('QRIS payment confirmed!')),
          );
        }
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
        title: const Text('Cancel Booking?'),
        content: Text(
          'Cancel booking ${ticket.idParkir} for Slot ${ticket.kodeSlot}? The slot will be released immediately.',
        ),
        actions: [
          TextButton(onPressed: () => Navigator.pop(ctx, false), child: const Text('Keep')),
          ElevatedButton(
            style: ElevatedButton.styleFrom(
              backgroundColor: AppColors.red,
              minimumSize: const Size(100, 42),
            ),
            onPressed: () => Navigator.pop(ctx, true),
            child: const Text('Cancel Booking'),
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
        padding: const EdgeInsets.fromLTRB(16, 16, 16, 28),
        children: [
          if (_error != null) ...[
            Container(
              padding: const EdgeInsets.all(12),
              margin: const EdgeInsets.only(bottom: 14),
              decoration: BoxDecoration(
                color: AppColors.redBg,
                borderRadius: BorderRadius.circular(8),
                border: const Border(left: BorderSide(color: AppColors.red, width: 4)),
              ),
              child: Text(_error!, style: const TextStyle(fontSize: 13, color: AppColors.redText)),
            ),
          ],

          if (_ticket == null)
            _buildEmptyState()
          else
            // Real-time Firebase listener: otomatis reload argo & status saat Petugas klik Gate In / Relokasi / Gate Out!
            StreamBuilder<Map<String, dynamic>?>(
              stream: _ticketStream,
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
                return _buildActiveTicketCard(_ticket!);
              },
            ),

          if (_recent.isNotEmpty) ...[
            const SizedBox(height: 24),
            const Text(
              'Recent History',
              style: TextStyle(fontSize: 15, fontWeight: FontWeight.w700, color: AppColors.ink),
            ),
            const SizedBox(height: 10),
            ..._recent.map(_buildHistoryRow),
          ],
        ],
      ),
    );
  }

  Widget _buildEmptyState() {
    return Container(
      padding: const EdgeInsets.all(28),
      decoration: BoxDecoration(
        color: AppColors.surface,
        borderRadius: BorderRadius.circular(12),
        border: Border.all(color: AppColors.line),
      ),
      child: Column(
        children: [
          Container(
            width: 56,
            height: 56,
            decoration: BoxDecoration(
              color: AppColors.brandSoft,
              borderRadius: BorderRadius.circular(14),
            ),
            child: const Icon(Icons.confirmation_number_outlined, color: AppColors.brand, size: 28),
          ),
          const SizedBox(height: 14),
          const Text(
            'No active ticket',
            style: TextStyle(fontSize: 16, fontWeight: FontWeight.w700, color: AppColors.ink),
          ),
          const SizedBox(height: 6),
          const Text(
            'Book a parking slot from the Home tab to get your gate QR code here.',
            textAlign: TextAlign.center,
            style: TextStyle(fontSize: 13, color: AppColors.ink2),
          ),
          const SizedBox(height: 18),
          ElevatedButton(
            onPressed: widget.onBookNow,
            child: const Text('Browse Parking Locations'),
          ),
        ],
      ),
    );
  }

  Widget _buildActiveTicketCard(ActiveTicket t) {
    final isParked = t.isParked;
    final due = t.remainingDue;
    final statusColor = isParked ? AppColors.redText : AppColors.orangeText;
    final statusBg = isParked ? AppColors.redBg : AppColors.orangeBg;
    final statusBorder = isParked ? AppColors.redBorder : AppColors.orangeBorder;

    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        // Relocation Banner (UJI-12)
        if (t.isRelocated) ...[
          Container(
            padding: const EdgeInsets.all(14),
            margin: const EdgeInsets.only(bottom: 14),
            decoration: BoxDecoration(
              color: AppColors.orangeBg,
              borderRadius: BorderRadius.circular(10),
              border: const Border(left: BorderSide(color: AppColors.orange, width: 4)),
            ),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                const Text(
                  'Automatic Slot Relocation',
                  style: TextStyle(fontSize: 13, fontWeight: FontWeight.w700, color: AppColors.orangeText),
                ),
                const SizedBox(height: 4),
                Text(
                  'Your original slot (${t.relocatedFrom}) was still occupied. You have been moved to Slot ${t.kodeSlot} at no extra charge.',
                  style: const TextStyle(fontSize: 12, color: AppColors.ink),
                ),
              ],
            ),
          ),
        ],

        Container(
          padding: const EdgeInsets.all(20),
          decoration: BoxDecoration(
            color: AppColors.surface,
            borderRadius: BorderRadius.circular(12),
            border: Border.all(color: AppColors.line),
          ),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              Row(
                mainAxisAlignment: MainAxisAlignment.spaceBetween,
                children: [
                  Container(
                    padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
                    decoration: BoxDecoration(
                      color: statusBg,
                      borderRadius: BorderRadius.circular(99),
                      border: Border.all(color: statusBorder),
                    ),
                    child: Text(
                      isParked ? 'Parked Now' : 'Booked',
                      style: TextStyle(fontSize: 12, fontWeight: FontWeight.w700, color: statusColor),
                    ),
                  ),
                  Text(t.idParkir, style: AppTheme.mono(fontSize: 12, color: AppColors.ink2)),
                ],
              ),
              const SizedBox(height: 16),

              // Slot + Plate focus header
              Container(
                padding: const EdgeInsets.all(14),
                decoration: BoxDecoration(
                  color: AppColors.fill,
                  borderRadius: BorderRadius.circular(10),
                ),
                child: Row(
                  children: [
                    Container(
                      padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 10),
                      decoration: BoxDecoration(
                        color: AppColors.brand,
                        borderRadius: BorderRadius.circular(8),
                      ),
                      child: Column(
                        children: [
                          const Text('SLOT', style: TextStyle(fontSize: 10, color: Colors.white70)),
                          Text(t.kodeSlot, style: AppTheme.mono(fontSize: 20, color: Colors.white)),
                        ],
                      ),
                    ),
                    const SizedBox(width: 14),
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(t.platFormatted, style: AppTheme.mono(fontSize: 18)),
                          const SizedBox(height: 2),
                          Text(t.namaLokasi, style: const TextStyle(fontSize: 13, fontWeight: FontWeight.w600)),
                          if (t.namaZona.isNotEmpty)
                            Text(t.namaZona, style: const TextStyle(fontSize: 12, color: AppColors.ink2)),
                        ],
                      ),
                    ),
                  ],
                ),
              ),
              const SizedBox(height: 18),

              // Gate QR Code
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
                    size: 170,
                    backgroundColor: Colors.white,
                  ),
                ),
              ),
              const SizedBox(height: 8),
              Text(
                isParked
                    ? 'Show this QR code at the Exit Gate'
                    : 'Show this QR code to staff at the Entry Gate',
                textAlign: TextAlign.center,
                style: const TextStyle(fontSize: 12, color: AppColors.ink2),
              ),
              const SizedBox(height: 18),
              const Divider(height: 1, color: AppColors.line),
              const SizedBox(height: 14),

              // Schedule / Billing Info
              if (t.isBooked) ...[
                _kvRow('Arrival Window', '${Formatters.timeWib(t.waktuBookingMulai)} - ${Formatters.timeWib(t.waktuBookingSelesai)}'),
                _kvRow('Check-in Deadline', 'Max 15 minutes after arrival time'),
                _kvRow('Booking Fee', Formatters.rupiah(t.biayaTotal), mono: true),
                _kvRow(
                  'Payment Status',
                  due == 0 ? 'Paid via QRIS' : 'Unpaid (${Formatters.rupiah(due)})',
                  valueColor: due == 0 ? AppColors.greenText : AppColors.orangeText,
                ),
              ] else ...[
                _kvRow('Checked In', Formatters.dateTimeWib(t.waktuMasuk)),
                _kvRow('Duration', '${t.bill?.durasiJam ?? 1} hour(s)', mono: true),
                _kvRow('Total Fee', Formatters.rupiah(t.bill?.biayaTotal ?? t.biayaTotal), mono: true),
                if ((t.bill?.dendaOverstay ?? 0) > 0)
                  _kvRow('Overstay Fee', Formatters.rupiah(t.bill!.dendaOverstay), mono: true, valueColor: AppColors.redText),
                _kvRow('Paid via QRIS', Formatters.rupiah(t.bill?.nominalBayarQris ?? t.nominalBayarQris), mono: true, valueColor: AppColors.greenText),
                const SizedBox(height: 6),
                Row(
                  mainAxisAlignment: MainAxisAlignment.spaceBetween,
                  children: [
                    const Text('Remaining Due', style: TextStyle(fontSize: 14, fontWeight: FontWeight.w700)),
                    Text(
                      Formatters.rupiah(due),
                      style: AppTheme.mono(
                        fontSize: 20,
                        color: due == 0 ? AppColors.greenText : AppColors.brand,
                      ),
                    ),
                  ],
                ),
              ],

              const SizedBox(height: 18),
              if (due > 0) ...[
                ElevatedButton.icon(
                  onPressed: _busy ? null : () => _openQrisSheet(t),
                  icon: const Icon(Icons.qr_code_2_rounded, size: 20),
                  label: Text(
                    isParked
                        ? 'Pay Remaining via QRIS (${Formatters.rupiah(due)})'
                        : 'Pay Booking via QRIS (${Formatters.rupiah(due)})',
                  ),
                ),
              ] else ...[
                Container(
                  padding: const EdgeInsets.all(12),
                  decoration: BoxDecoration(
                    color: AppColors.greenBg,
                    borderRadius: BorderRadius.circular(8),
                    border: Border.all(color: AppColors.greenBorder),
                  ),
                  child: Row(
                    children: [
                      const Icon(Icons.check_circle_rounded, color: AppColors.green, size: 18),
                      const SizedBox(width: 8),
                      Expanded(
                        child: Text(
                          isParked
                              ? 'Paid in full. Proceed to the Exit Gate — extra time past the paid hour is settled at exit.'
                              : 'Booking fee paid. Arrive within 15 minutes of your scheduled time.',
                          style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w600, color: AppColors.greenText),
                        ),
                      ),
                    ],
                  ),
                ),
              ],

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
          ),
        ),
      ],
    );
  }

  Widget _kvRow(String label, String value, {bool mono = false, Color? valueColor}) {
    return Padding(
      padding: const EdgeInsets.only(bottom: 8),
      child: Row(
        mainAxisAlignment: MainAxisAlignment.spaceBetween,
        children: [
          Text(label, style: const TextStyle(fontSize: 13, color: AppColors.ink2)),
          const SizedBox(width: 12),
          Flexible(
            child: Text(
              value,
              textAlign: TextAlign.right,
              style: mono
                  ? AppTheme.mono(fontSize: 13, color: valueColor ?? AppColors.ink)
                  : TextStyle(fontSize: 13, fontWeight: FontWeight.w600, color: valueColor ?? AppColors.ink),
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildHistoryRow(ActiveTicket h) {
    final completed = h.statusParkir == 'selesai';
    return Container(
      margin: const EdgeInsets.only(bottom: 8),
      padding: const EdgeInsets.all(14),
      decoration: BoxDecoration(
        color: AppColors.surface,
        borderRadius: BorderRadius.circular(10),
        border: Border.all(color: AppColors.line),
      ),
      child: Row(
        children: [
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(h.namaLokasi, style: const TextStyle(fontSize: 13, fontWeight: FontWeight.w700)),
                const SizedBox(height: 2),
                Text(
                  '${h.platFormatted} · Slot ${h.kodeSlot}',
                  style: AppTheme.mono(fontSize: 11, fontWeight: FontWeight.w500, color: AppColors.ink2),
                ),
              ],
            ),
          ),
          Column(
            crossAxisAlignment: CrossAxisAlignment.end,
            children: [
              Text(
                completed ? Formatters.rupiah(h.biayaTotal) : 'Cancelled',
                style: AppTheme.mono(
                  fontSize: 12,
                  color: completed ? AppColors.ink : AppColors.inkMuted,
                ),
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
        setState(() => _statusMsg = 'Still waiting for payment settlement from Midtrans.');
      }
    } on ApiException catch (e) {
      if (mounted && !silent) setState(() => _statusMsg = e.message);
    } catch (_) {
      // Ignore transient network hiccups during silent background polling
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
          padding: const EdgeInsets.fromLTRB(24, 32, 24, 36),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              Container(
                width: 80,
                height: 80,
                decoration: BoxDecoration(
                  color: AppColors.greenBg,
                  shape: BoxShape.circle,
                  border: Border.all(color: AppColors.greenBorder, width: 2),
                ),
                child: const Icon(Icons.check_rounded, size: 46, color: AppColors.green),
              ),
              const SizedBox(height: 18),
              const Text(
                'Payment Successful!',
                style: TextStyle(fontSize: 20, fontWeight: FontWeight.w700, color: AppColors.ink),
              ),
              const SizedBox(height: 6),
              Text(
                Formatters.rupiah(_charge.grossAmount),
                style: AppTheme.mono(fontSize: 22, color: AppColors.greenText),
              ),
              const SizedBox(height: 8),
              const Text(
                'Your parking ticket has been updated automatically.',
                textAlign: TextAlign.center,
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
        padding: const EdgeInsets.fromLTRB(20, 16, 20, 24),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            Center(
              child: Container(
                width: 40,
                height: 4,
                decoration: BoxDecoration(color: AppColors.lineStrong, borderRadius: BorderRadius.circular(99)),
              ),
            ),
            const SizedBox(height: 14),
            const Text(
              'QRIS Payment',
              textAlign: TextAlign.center,
              style: TextStyle(fontSize: 18, fontWeight: FontWeight.w700),
            ),
            const SizedBox(height: 4),
            Text(
              Formatters.rupiah(_charge.grossAmount),
              textAlign: TextAlign.center,
              style: AppTheme.mono(fontSize: 24, color: AppColors.brand),
            ),
            const SizedBox(height: 8),
            Center(
              child: Container(
                padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
                decoration: BoxDecoration(
                  color: AppColors.brandSoft,
                  borderRadius: BorderRadius.circular(99),
                ),
                child: const Row(
                  mainAxisSize: MainAxisSize.min,
                  children: [
                    SizedBox(
                      width: 10,
                      height: 10,
                      child: CircularProgressIndicator(strokeWidth: 1.8, color: AppColors.brand),
                    ),
                    SizedBox(width: 7),
                    Text(
                      'Waiting for payment · Auto-checking...',
                      style: TextStyle(fontSize: 11, fontWeight: FontWeight.w600, color: AppColors.brand),
                    ),
                  ],
                ),
              ),
            ),
            const SizedBox(height: 14),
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
              'Order ID: ${_charge.orderId}',
              textAlign: TextAlign.center,
              style: AppTheme.mono(fontSize: 11, fontWeight: FontWeight.w500, color: AppColors.inkMuted),
            ),
            if (hasSimulatorUrl) ...[
              const SizedBox(height: 10),
              OutlinedButton.icon(
                style: OutlinedButton.styleFrom(
                  minimumSize: const Size.fromHeight(40),
                  foregroundColor: AppColors.brand,
                  side: const BorderSide(color: AppColors.lineStrong),
                ),
                onPressed: () {
                  Clipboard.setData(ClipboardData(text: _charge.qrUrl!));
                  ScaffoldMessenger.of(context).showSnackBar(
                    const SnackBar(
                      content: Text('Copied QR Image URL — paste it in Midtrans QRIS Simulator.'),
                      duration: Duration(seconds: 3),
                    ),
                  );
                },
                icon: const Icon(Icons.copy_rounded, size: 15),
                label: const Text('Copy QR Image URL (Midtrans Simulator)', style: TextStyle(fontSize: 12)),
              ),
            ],
            if (_statusMsg != null) ...[
              const SizedBox(height: 10),
              Container(
                padding: const EdgeInsets.all(10),
                decoration: BoxDecoration(
                  color: AppColors.orangeBg,
                  borderRadius: BorderRadius.circular(8),
                ),
                child: Text(
                  _statusMsg!,
                  textAlign: TextAlign.center,
                  style: const TextStyle(fontSize: 12, color: AppColors.orangeText),
                ),
              ),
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
            const SizedBox(height: 6),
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
