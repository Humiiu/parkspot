import 'package:flutter/material.dart';
import '../models/parkspot_models.dart';
import '../services/api_service.dart';
import '../theme/app_theme.dart';
import 'booking_screen.dart';

class HomeScreen extends StatefulWidget {
  final MemberUser user;
  final VoidCallback onOpenTicketTab;
  final VoidCallback onOpenVehiclesTab;

  const HomeScreen({
    super.key,
    required this.user,
    required this.onOpenTicketTab,
    required this.onOpenVehiclesTab,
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
    _loadData();
  }

  Future<void> _loadData() async {
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      final results = await Future.wait([
        _api.getLocations(),
        _api.getActiveTicket(widget.user.idUser),
      ]);
      if (!mounted) return;
      setState(() {
        _locations = results[0] as List<MallLocation>;
        _activeTicket = (results[1] as Map<String, dynamic>)['active_ticket'] as ActiveTicket?;
      });
    } on ApiException catch (e) {
      if (mounted) setState(() => _error = e.message);
    } catch (e) {
      if (mounted) setState(() => _error = e.toString());
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  Future<void> _openBooking(MallLocation mall) async {
    final booked = await Navigator.push<bool>(
      context,
      MaterialPageRoute(
        builder: (_) => BookingScreen(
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
      await _loadData();
      widget.onOpenTicketTab();
    } else {
      _loadData();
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
        padding: const EdgeInsets.fromLTRB(20, 20, 20, 28),
        children: [
          Text(
            'Hi, ${widget.user.namaLengkap.split(' ').first}',
            style: const TextStyle(
              fontSize: 24,
              fontWeight: FontWeight.w700,
              letterSpacing: -0.4,
              color: AppColors.ink,
            ),
          ),
          const SizedBox(height: 4),
          const Text(
            'Select a mall to view live slots or book ahead.',
            style: TextStyle(fontSize: 14, color: AppColors.ink2),
          ),

          if (_error != null) ...[
            const SizedBox(height: 16),
            InlineAlert(
              message: _error!,
              trailing: TextButton(onPressed: _loadData, child: const Text('Retry')),
            ),
          ],

          if (_activeTicket != null) ...[
            const SizedBox(height: 20),
            _buildActiveTicketBanner(_activeTicket!),
          ],

          const SizedBox(height: 24),
          Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              const Text(
                'Parking locations',
                style: TextStyle(fontSize: 13, fontWeight: FontWeight.w700, color: AppColors.ink2),
              ),
              Text(
                '${_locations.length} branches',
                style: const TextStyle(fontSize: 12, color: AppColors.inkMuted),
              ),
            ],
          ),
          const SizedBox(height: 8),
          const Divider(height: 1, color: AppColors.line),

          if (_locations.isEmpty && _error == null)
            const Padding(
              padding: EdgeInsets.symmetric(vertical: 40),
              child: Text(
                'No active parking locations right now.',
                textAlign: TextAlign.center,
                style: TextStyle(fontSize: 14, color: AppColors.ink2),
              ),
            )
          else
            ..._locations.map(_buildMallRow),
        ],
      ),
    );
  }

  Widget _buildActiveTicketBanner(ActiveTicket ticket) {
    final isParked = ticket.isParked;
    return InkWell(
      onTap: widget.onOpenTicketTab,
      borderRadius: BorderRadius.circular(10),
      child: Container(
        padding: const EdgeInsets.all(16),
        decoration: BoxDecoration(
          color: AppColors.brand,
          borderRadius: BorderRadius.circular(10),
        ),
        child: Row(
          children: [
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Row(
                    children: [
                      Container(
                        width: 7,
                        height: 7,
                        decoration: BoxDecoration(
                          color: isParked ? AppColors.redBorder : AppColors.orangeBorder,
                          shape: BoxShape.circle,
                        ),
                      ),
                      const SizedBox(width: 6),
                      Text(
                        isParked ? 'Parked now' : 'Active booking',
                        style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w600, color: Colors.white70),
                      ),
                    ],
                  ),
                  const SizedBox(height: 6),
                  Text(
                    ticket.namaLokasi,
                    style: const TextStyle(fontSize: 15, fontWeight: FontWeight.w700, color: Colors.white),
                    maxLines: 1,
                    overflow: TextOverflow.ellipsis,
                  ),
                  const SizedBox(height: 3),
                  Text(
                    '${ticket.platFormatted}   ${ticket.remainingDue > 0 ? Formatters.rupiah(ticket.remainingDue) : 'Paid'}',
                    style: AppTheme.mono(fontSize: 12, fontWeight: FontWeight.w500, color: Colors.white70),
                  ),
                ],
              ),
            ),
            const SizedBox(width: 12),
            Container(
              padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 8),
              decoration: BoxDecoration(
                color: Colors.white.withValues(alpha: 0.14),
                borderRadius: BorderRadius.circular(8),
              ),
              child: Column(
                children: [
                  const Text('Slot', style: TextStyle(fontSize: 10, color: Colors.white70)),
                  Text(ticket.kodeSlot, style: AppTheme.mono(fontSize: 17, color: Colors.white)),
                ],
              ),
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildMallRow(MallLocation mall) {
    final hasSlots = mall.slotKosong > 0;
    return Column(
      children: [
        InkWell(
          onTap: () => _openBooking(mall),
          child: Padding(
            padding: const EdgeInsets.symmetric(vertical: 16),
            child: Row(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        mall.namaLokasi,
                        style: const TextStyle(
                          fontSize: 16,
                          fontWeight: FontWeight.w700,
                          color: AppColors.ink,
                        ),
                      ),
                      const SizedBox(height: 4),
                      Text(
                        mall.alamat,
                        style: const TextStyle(fontSize: 13, color: AppColors.ink2, height: 1.35),
                        maxLines: 2,
                        overflow: TextOverflow.ellipsis,
                      ),
                      const SizedBox(height: 10),
                      Row(
                        children: [
                          Text('Car ', style: const TextStyle(fontSize: 12, color: AppColors.inkMuted)),
                          Text(
                            '${Formatters.rupiah(mall.tarifMobil)}/hr',
                            style: AppTheme.mono(fontSize: 12, fontWeight: FontWeight.w600, color: AppColors.ink),
                          ),
                          const SizedBox(width: 14),
                          Text('Motor ', style: const TextStyle(fontSize: 12, color: AppColors.inkMuted)),
                          Text(
                            '${Formatters.rupiah(mall.tarifMotor)}/hr',
                            style: AppTheme.mono(fontSize: 12, fontWeight: FontWeight.w600, color: AppColors.ink),
                          ),
                        ],
                      ),
                    ],
                  ),
                ),
                const SizedBox(width: 16),
                Column(
                  crossAxisAlignment: CrossAxisAlignment.end,
                  children: [
                    Text(
                      '${mall.slotKosong}',
                      style: AppTheme.mono(
                        fontSize: 22,
                        color: hasSlots ? AppColors.greenText : AppColors.redText,
                      ),
                    ),
                    Text(
                      'of ${mall.totalSlot} free',
                      style: const TextStyle(fontSize: 11, color: AppColors.inkMuted),
                    ),
                    const SizedBox(height: 10),
                    const Icon(Icons.chevron_right_rounded, size: 20, color: AppColors.inkMuted),
                  ],
                ),
              ],
            ),
          ),
        ),
        const Divider(height: 1, color: AppColors.line),
      ],
    );
  }
}
