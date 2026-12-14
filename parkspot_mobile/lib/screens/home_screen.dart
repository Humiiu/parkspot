import 'package:flutter/material.dart';
import '../models/parkspot_models.dart';
import '../services/api_service.dart';
import '../theme/app_theme.dart';
import 'booking_screen.dart';

class HomeScreen extends StatefulWidget {
  final MemberUser user;
  final VoidCallback onOpenTicketTab;
  final VoidCallback onOpenVehiclesTab;
  final Listenable? refreshSignal;

  const HomeScreen({
    super.key,
    required this.user,
    required this.onOpenTicketTab,
    required this.onOpenVehiclesTab,
    this.refreshSignal,
  });

  @override
  State<HomeScreen> createState() => _HomeScreenState();
}

class _HomeScreenState extends State<HomeScreen> {
  final ApiService _api = ApiService();

  bool _loading = true;
  String? _error;
  List<MallLocation> _locations = [];
  ActiveTicket? _activeTicket;

  @override
  void initState() {
    super.initState();
    widget.refreshSignal?.addListener(_onSilentRefresh);
    final cachedLocs = _api.peekLocations();
    final cachedTicket = _api.peekActiveTicket(widget.user.idUser);
    if (cachedLocs != null && cachedLocs.isNotEmpty) {
      _locations = cachedLocs;
      _activeTicket = cachedTicket?['active_ticket'] as ActiveTicket?;
      _loading = false;
      _loadData(silent: true);
    } else {
      _loadData();
    }
  }

  @override
  void dispose() {
    widget.refreshSignal?.removeListener(_onSilentRefresh);
    super.dispose();
  }

  void _onSilentRefresh() {
    _loadData(silent: _locations.isNotEmpty);
  }

  Future<void> _loadData({bool silent = false}) async {
    if (!silent) {
      setState(() {
        _loading = true;
        _error = null;
      });
    }
    try {
      final results = await Future.wait([
        _api.getLocations(),
        _api.getActiveTicket(widget.user.idUser),
      ]);
      if (!mounted) return;
      setState(() {
        _locations = results[0] as List<MallLocation>;
        _activeTicket = (results[1] as Map<String, dynamic>)['active_ticket'] as ActiveTicket?;
        _error = null;
      });
    } on ApiException catch (e) {
      if (mounted && !silent) setState(() => _error = e.message);
    } catch (e) {
      if (mounted && !silent) setState(() => _error = e.toString());
    } finally {
      if (mounted && !silent) setState(() => _loading = false);
    }
  }

  Future<void> _openBooking(MallLocation mall) async {
    final booked = await Navigator.push<bool>(
      context,
      AppTheme.fadeSlideRoute<bool>(
        BookingScreen(
          user: widget.user,
          location: mall,
          onNeedAddVehicle: () {
            Navigator.pop(context, false);
            widget.onOpenVehiclesTab();
          },
        ),
      ),
    );
    if (booked == true) {
      await _loadData(silent: _locations.isNotEmpty);
      widget.onOpenTicketTab();
    } else {
      _loadData(silent: _locations.isNotEmpty);
    }
  }

  @override
  Widget build(BuildContext context) {
    if (_loading && _locations.isEmpty) {
      return const Center(child: CircularProgressIndicator(color: AppColors.brand));
    }

    return RefreshIndicator(
      color: AppColors.brand,
      onRefresh: _loadData,
      child: ListView(
        padding: const EdgeInsets.fromLTRB(16, 16, 16, 28),
        children: [
          Text(
            'Welcome, ${widget.user.namaLengkap}',
            style: const TextStyle(fontSize: 20, fontWeight: FontWeight.w700, color: AppColors.ink),
          ),
          const SizedBox(height: 4),
          const Text(
            'Choose a parking location to view real-time availability or book a slot.',
            style: TextStyle(fontSize: 13, color: AppColors.ink2),
          ),
          const SizedBox(height: 16),

          if (_error != null) ...[
            Container(
              padding: const EdgeInsets.all(12),
              margin: const EdgeInsets.only(bottom: 16),
              decoration: BoxDecoration(
                color: AppColors.redBg,
                borderRadius: BorderRadius.circular(10),
                border: const Border(left: BorderSide(color: AppColors.red, width: 4)),
              ),
              child: Row(
                children: [
                  Expanded(
                    child: Text(_error!, style: const TextStyle(fontSize: 13, color: AppColors.redText)),
                  ),
                  TextButton(onPressed: _loadData, child: const Text('Retry')),
                ],
              ),
            ),
          ],

          // Active ticket shortcut banner (C2 v2)
          if (_activeTicket != null) ...[
            _buildActiveTicketBanner(_activeTicket!),
            const SizedBox(height: 20),
          ],

          Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              const Text(
                'Parking Locations',
                style: TextStyle(fontSize: 15, fontWeight: FontWeight.w700, color: AppColors.ink),
              ),
              Text(
                '${_locations.length} branches',
                style: const TextStyle(fontSize: 12, color: AppColors.inkMuted),
              ),
            ],
          ),
          const SizedBox(height: 10),

          if (_locations.isEmpty && _error == null)
            Container(
              padding: const EdgeInsets.all(24),
              decoration: BoxDecoration(
                color: AppColors.surface,
                borderRadius: BorderRadius.circular(10),
                border: Border.all(color: AppColors.line),
              ),
              child: const Text(
                'No active parking locations available right now.',
                textAlign: TextAlign.center,
                style: TextStyle(fontSize: 13, color: AppColors.ink2),
              ),
            )
          else
            ..._locations.map((mall) => Padding(
                  padding: const EdgeInsets.only(bottom: 12),
                  child: _buildMallCard(mall),
                )),
        ],
      ),
    );
  }

  Widget _buildActiveTicketBanner(ActiveTicket ticket) {
    final isParked = ticket.isParked;
    final isPending = ticket.isPendingPayment;
    final badgeLabel = isParked
        ? 'Parked Now'
        : (isPending ? 'Pending Payment' : 'Active Booking');
    return InkWell(
      onTap: widget.onOpenTicketTab,
      borderRadius: BorderRadius.circular(10),
      child: Container(
        padding: const EdgeInsets.all(14),
        decoration: BoxDecoration(
          color: AppColors.brand,
          borderRadius: BorderRadius.circular(10),
        ),
        child: Row(
          children: [
            Container(
              padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 8),
              decoration: BoxDecoration(
                color: Colors.white.withValues(alpha: 0.14),
                borderRadius: BorderRadius.circular(8),
              ),
              child: Column(
                children: [
                  const Text(
                    'SLOT',
                    style: TextStyle(fontSize: 10, fontWeight: FontWeight.w600, color: Colors.white70),
                  ),
                  Text(
                    ticket.kodeSlot,
                    style: AppTheme.mono(fontSize: 16, color: Colors.white),
                  ),
                ],
              ),
            ),
            const SizedBox(width: 12),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Container(
                    padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 2),
                    decoration: BoxDecoration(
                      color: isParked ? AppColors.red : AppColors.orange,
                      borderRadius: BorderRadius.circular(99),
                    ),
                    child: Text(
                      badgeLabel,
                      style: const TextStyle(fontSize: 11, fontWeight: FontWeight.w700, color: Colors.white),
                    ),
                  ),
                  const SizedBox(height: 6),
                  Text(
                    ticket.namaLokasi,
                    style: const TextStyle(fontSize: 14, fontWeight: FontWeight.w700, color: Colors.white),
                    maxLines: 1,
                    overflow: TextOverflow.ellipsis,
                  ),
                  const SizedBox(height: 2),
                  Text(
                    isPending
                        ? '${ticket.platFormatted} · Pay within 10m to lock slot'
                        : '${ticket.platFormatted} · ${ticket.remainingDue > 0 ? 'Due ${Formatters.rupiah(ticket.remainingDue)}' : 'Paid'}',
                    style: AppTheme.mono(fontSize: 12, fontWeight: FontWeight.w500, color: Colors.white70),
                  ),
                ],
              ),
            ),
            const Icon(Icons.chevron_right_rounded, color: Colors.white),
          ],
        ),
      ),
    );
  }

  Widget _buildMallCard(MallLocation mall) {
    final hasSlots = mall.slotKosong > 0;
    return InkWell(
      onTap: () => _openBooking(mall),
      borderRadius: BorderRadius.circular(10),
      child: Container(
        padding: const EdgeInsets.all(16),
        decoration: BoxDecoration(
          color: AppColors.surface,
          borderRadius: BorderRadius.circular(10),
          border: Border.all(color: AppColors.line),
        ),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        mall.namaLokasi,
                        style: const TextStyle(
                          fontSize: 15,
                          fontWeight: FontWeight.w700,
                          color: AppColors.ink,
                        ),
                      ),
                      const SizedBox(height: 3),
                      Text(
                        mall.alamat,
                        style: const TextStyle(fontSize: 12, color: AppColors.ink2),
                        maxLines: 2,
                        overflow: TextOverflow.ellipsis,
                      ),
                    ],
                  ),
                ),
                const SizedBox(width: 10),
                Container(
                  padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 5),
                  decoration: BoxDecoration(
                    color: hasSlots ? AppColors.greenBg : AppColors.redBg,
                    borderRadius: BorderRadius.circular(99),
                    border: Border.all(
                      color: hasSlots ? AppColors.greenBorder : AppColors.redBorder,
                    ),
                  ),
                  child: Text(
                    '${mall.slotKosong}/${mall.totalSlot} free',
                    style: AppTheme.mono(
                      fontSize: 11,
                      color: hasSlots ? AppColors.greenText : AppColors.redText,
                    ),
                  ),
                ),
              ],
            ),
            const SizedBox(height: 12),
            const Divider(height: 1, color: AppColors.line),
            const SizedBox(height: 10),
            Row(
              children: [
                Expanded(
                  child: _rateChip('Car', '${Formatters.rupiah(mall.tarifMobil)}/hr'),
                ),
                Container(width: 1, height: 24, color: AppColors.line),
                Expanded(
                  child: Padding(
                    padding: const EdgeInsets.only(left: 12),
                    child: _rateChip('Motorcycle', '${Formatters.rupiah(mall.tarifMotor)}/hr'),
                  ),
                ),
                const Text(
                  'Book',
                  style: TextStyle(
                    fontSize: 13,
                    fontWeight: FontWeight.w700,
                    color: AppColors.brand,
                  ),
                ),
                const SizedBox(width: 2),
                const Icon(Icons.arrow_forward_rounded, size: 16, color: AppColors.brand),
              ],
            ),
          ],
        ),
      ),
    );
  }

  Widget _rateChip(String label, String price) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(label, style: const TextStyle(fontSize: 11, color: AppColors.inkMuted)),
        const SizedBox(height: 2),
        Text(price, style: AppTheme.mono(fontSize: 12, color: AppColors.ink)),
      ],
    );
  }
}
