import 'package:flutter/material.dart';
import '../models/parkspot_models.dart';
import '../services/api_service.dart';
import '../theme/app_theme.dart';

class HistoryScreen extends StatefulWidget {
  final MemberUser user;
  final Listenable? refreshSignal;

  const HistoryScreen({
    super.key,
    required this.user,
    this.refreshSignal,
  });

  @override
  State<HistoryScreen> createState() => _HistoryScreenState();
}

class _HistoryScreenState extends State<HistoryScreen> {
  final ApiService _api = ApiService();

  bool _loading = true;
  String? _error;
  String _filter = 'all'; // all | selesai | batal
  Map<String, dynamic> _summary = {};
  List<ActiveTicket> _items = [];

  @override
  void initState() {
    super.initState();
    widget.refreshSignal?.addListener(_onSilentRefresh);
    final cached = _api.peekUserTransactions(widget.user.idUser);
    if (cached != null) {
      _summary = (cached['summary'] as Map<String, dynamic>?) ?? {};
      _items = (cached['transactions'] as List<ActiveTicket>?) ?? [];
      _loading = false;
      _load(silent: true);
    } else {
      _load();
    }
  }

  @override
  void dispose() {
    widget.refreshSignal?.removeListener(_onSilentRefresh);
    super.dispose();
  }

  void _onSilentRefresh() {
    _load(silent: !_loading);
  }

  Future<void> _load({bool silent = false}) async {
    if (!silent) {
      setState(() {
        _loading = true;
        _error = null;
      });
    }
    try {
      final data = await _api.getUserTransactions(
        widget.user.idUser,
        status: _filter,
      );
      if (!mounted) return;
      setState(() {
        _summary = (data['summary'] as Map<String, dynamic>?) ?? {};
        _items = (data['transactions'] as List<ActiveTicket>?) ?? [];
        _error = null;
      });
    } on ApiException catch (e) {
      if (mounted && !silent) setState(() => _error = e.message);
    } finally {
      if (mounted && !silent) setState(() => _loading = false);
    }
  }

  String _statusLabel(ActiveTicket h) {
    if (h.statusParkir == 'selesai') return 'Completed';
    if (h.alasanBatal == 'payment_timeout') return 'Expired (Unpaid)';
    if (h.alasanBatal == 'no_show') return 'Cancelled (No-Show)';
    return 'Cancelled';
  }

  String _methodLabel(ActiveTicket h) {
    switch (h.metodeBayar.toLowerCase()) {
      case 'tunai':
        return 'Cash';
      case 'qris':
      case 'booking_qris':
        return h.statusBayar == 'lunas_qris' ? 'QRIS' : 'Unpaid';
      case 'qris+tunai':
        return 'QRIS + Cash';
      default:
        return h.statusBayar == 'belum_bayar' ? 'Unpaid' : h.metodeBayar.toUpperCase();
    }
  }

  @override
  Widget build(BuildContext context) {
    if (_loading && _items.isEmpty) {
      return const Center(child: CircularProgressIndicator(color: AppColors.brand));
    }

    final completed = (_summary['completed'] as num?)?.toInt() ?? 0;
    final cancelled = (_summary['cancelled'] as num?)?.toInt() ?? 0;
    final totalSpent = (_summary['total_spent'] as num?)?.toInt() ?? 0;

    return RefreshIndicator(
      color: AppColors.brand,
      onRefresh: _load,
      child: ListView(
        padding: const EdgeInsets.fromLTRB(16, 16, 16, 28),
        children: [
          const Text(
            'Transaction History',
            style: TextStyle(fontSize: 20, fontWeight: FontWeight.w700, color: AppColors.ink),
          ),
          const SizedBox(height: 4),
          const Text(
            'Completed parking sessions and cancelled bookings.',
            style: TextStyle(fontSize: 13, color: AppColors.ink2),
          ),
          const SizedBox(height: 14),

          // Summary strip
          Row(
            children: [
              Expanded(
                child: _statBox('Completed', '$completed', AppColors.greenText),
              ),
              const SizedBox(width: 8),
              Expanded(
                child: _statBox('Cancelled', '$cancelled', AppColors.ink2),
              ),
              const SizedBox(width: 8),
              Expanded(
                flex: 2,
                child: _statBox('Total Spent', Formatters.rupiah(totalSpent), AppColors.brand),
              ),
            ],
          ),
          const SizedBox(height: 14),

          // Filter chips
          Wrap(
            spacing: 8,
            children: [
              _filterChip('all', 'All'),
              _filterChip('selesai', 'Completed'),
              _filterChip('batal', 'Cancelled'),
            ],
          ),
          const SizedBox(height: 14),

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

          if (_items.isEmpty)
            Container(
              padding: const EdgeInsets.all(28),
              decoration: BoxDecoration(
                color: AppColors.surface,
                borderRadius: BorderRadius.circular(12),
                border: Border.all(color: AppColors.line),
              ),
              child: const Column(
                children: [
                  Icon(Icons.receipt_long_outlined, size: 32, color: AppColors.inkMuted),
                  SizedBox(height: 10),
                  Text(
                    'No transaction history yet',
                    style: TextStyle(fontSize: 15, fontWeight: FontWeight.w700, color: AppColors.ink),
                  ),
                  SizedBox(height: 4),
                  Text(
                    'Your completed parking sessions and cancelled bookings will appear here.',
                    textAlign: TextAlign.center,
                    style: TextStyle(fontSize: 12, color: AppColors.ink2),
                  ),
                ],
              ),
            )
          else
            ..._items.map(_buildCard),
        ],
      ),
    );
  }

  Widget _statBox(String label, String value, Color valueColor) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 10),
      decoration: BoxDecoration(
        color: AppColors.surface,
        borderRadius: BorderRadius.circular(10),
        border: Border.all(color: AppColors.line),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(label, style: const TextStyle(fontSize: 11, color: AppColors.inkMuted)),
          const SizedBox(height: 2),
          Text(
            value,
            maxLines: 1,
            overflow: TextOverflow.ellipsis,
            style: AppTheme.mono(fontSize: 13, color: valueColor),
          ),
        ],
      ),
    );
  }

  Widget _filterChip(String key, String label) {
    final active = _filter == key;
    return ChoiceChip(
      label: Text(label),
      selected: active,
      selectedColor: AppColors.brandSoft,
      side: BorderSide(color: active ? AppColors.brand : AppColors.lineStrong),
      labelStyle: TextStyle(
        fontSize: 12,
        fontWeight: active ? FontWeight.w700 : FontWeight.w500,
        color: active ? AppColors.brand : AppColors.ink,
      ),
      onSelected: (_) {
        if (_filter == key) return;
        setState(() => _filter = key);
        _load();
      },
    );
  }

  Widget _buildCard(ActiveTicket h) {
    final completed = h.statusParkir == 'selesai';
    final tsIso = h.waktuKeluar.isNotEmpty
        ? h.waktuKeluar
        : (h.waktuMasuk.isNotEmpty ? h.waktuMasuk : h.waktuBookingMulai);

    return Container(
      margin: const EdgeInsets.only(bottom: 10),
      padding: const EdgeInsets.all(14),
      decoration: BoxDecoration(
        color: AppColors.surface,
        borderRadius: BorderRadius.circular(10),
        border: Border.all(color: AppColors.line),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Expanded(
                child: Text(
                  h.namaLokasi,
                  style: const TextStyle(fontSize: 14, fontWeight: FontWeight.w700, color: AppColors.ink),
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                ),
              ),
              const SizedBox(width: 8),
              Container(
                padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                decoration: BoxDecoration(
                  color: completed ? AppColors.greenBg : AppColors.fill,
                  borderRadius: BorderRadius.circular(99),
                  border: Border.all(color: completed ? AppColors.greenBorder : AppColors.lineStrong),
                ),
                child: Text(
                  _statusLabel(h),
                  style: TextStyle(
                    fontSize: 10,
                    fontWeight: FontWeight.w700,
                    color: completed ? AppColors.greenText : AppColors.ink2,
                  ),
                ),
              ),
            ],
          ),
          const SizedBox(height: 6),
          Text(
            '${h.platFormatted} · Slot ${h.kodeSlot}${h.namaZona.isNotEmpty ? ' (${h.namaZona})' : ''}',
            style: AppTheme.mono(fontSize: 12, fontWeight: FontWeight.w600, color: AppColors.ink2),
          ),
          const SizedBox(height: 8),
          const Divider(height: 1, color: AppColors.line),
          const SizedBox(height: 8),
          Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    Formatters.dateTimeWib(tsIso),
                    style: const TextStyle(fontSize: 11, color: AppColors.inkMuted),
                  ),
                  Text(
                    '${h.idParkir} · ${_methodLabel(h)}',
                    style: AppTheme.mono(fontSize: 10, fontWeight: FontWeight.w500, color: AppColors.inkMuted),
                  ),
                ],
              ),
              Column(
                crossAxisAlignment: CrossAxisAlignment.end,
                children: [
                  Text(
                    completed ? Formatters.rupiah(h.biayaTotal) : 'Rp 0',
                    style: AppTheme.mono(
                      fontSize: 14,
                      color: completed ? AppColors.ink : AppColors.inkMuted,
                    ),
                  ),
                  if (completed && h.durasiJam > 0)
                    Text(
                      '${h.durasiJam} ${h.durasiJam == 1 ? 'hr' : 'hrs'}',
                      style: const TextStyle(fontSize: 11, color: AppColors.ink2),
                    ),
                ],
              ),
            ],
          ),
        ],
      ),
    );
  }
}
