import 'package:flutter/material.dart';
import '../models/parkspot_models.dart';
import '../services/api_service.dart';
import '../theme/app_theme.dart';
import 'history_screen.dart';
import 'home_screen.dart';
import 'ticket_screen.dart';
import 'vehicles_screen.dart';

class MainShell extends StatefulWidget {
  final MemberUser user;
  final VoidCallback onSignOut;

  const MainShell({
    super.key,
    required this.user,
    required this.onSignOut,
  });

  @override
  State<MainShell> createState() => _MainShellState();
}

class _MainShellState extends State<MainShell> {
  int _tabIndex = 0;
  // Lazy-mount tab: hanya mount tab saat pertama dibuka (cegah 4 HTTP call serentak saat login)
  final Set<int> _mountedTabs = {0};
  final Map<int, DateTime> _lastTabRefresh = {};
  static const Duration _refreshCooldown = Duration(seconds: 15);

  final List<ValueNotifier<int>> _tabRefreshSignals = [
    ValueNotifier<int>(0),
    ValueNotifier<int>(0),
    ValueNotifier<int>(0),
    ValueNotifier<int>(0),
  ];

  @override
  void dispose() {
    for (final n in _tabRefreshSignals) {
      n.dispose();
    }
    super.dispose();
  }

  void _switchTab(int index, {bool forceRefresh = false}) {
    final alreadyMounted = _mountedTabs.contains(index);
    if (_tabIndex != index || !alreadyMounted) {
      setState(() {
        _mountedTabs.add(index);
        _tabIndex = index;
      });
    }
    if (alreadyMounted) {
      final now = DateTime.now();
      final last = _lastTabRefresh[index];
      if (forceRefresh || last == null || now.difference(last) >= _refreshCooldown) {
        _lastTabRefresh[index] = now;
        _tabRefreshSignals[index].value += 1;
      }
    } else {
      _lastTabRefresh[index] = DateTime.now();
    }
  }

  Future<void> _confirmSignOut() async {
    final yes = await showDialog<bool>(
      context: context,
      builder: (ctx) => AlertDialog(
        title: const Text('Sign Out?'),
        content: Text('Sign out of ${widget.user.namaLengkap} (@${widget.user.username})?'),
        actions: [
          TextButton(onPressed: () => Navigator.pop(ctx, false), child: const Text('Cancel')),
          ElevatedButton(
            style: ElevatedButton.styleFrom(minimumSize: const Size(96, 40)),
            onPressed: () => Navigator.pop(ctx, true),
            child: const Text('Sign Out'),
          ),
        ],
      ),
    );
    if (yes == true) {
      ApiService.clearCache();
      widget.onSignOut();
    }
  }

  @override
  Widget build(BuildContext context) {
    final tabs = <Widget>[
      HomeScreen(
        key: const ValueKey('home_tab'),
        user: widget.user,
        refreshSignal: _tabRefreshSignals[0],
        onOpenTicketTab: () => _switchTab(1, forceRefresh: true),
        onOpenVehiclesTab: () => _switchTab(3),
      ),
      _mountedTabs.contains(1)
          ? TicketScreen(
              key: const ValueKey('ticket_tab'),
              user: widget.user,
              refreshSignal: _tabRefreshSignals[1],
              onBookNow: () => _switchTab(0),
              onOpenHistoryTab: () => _switchTab(2, forceRefresh: true),
            )
          : const SizedBox.shrink(),
      _mountedTabs.contains(2)
          ? HistoryScreen(
              key: const ValueKey('history_tab'),
              user: widget.user,
              refreshSignal: _tabRefreshSignals[2],
            )
          : const SizedBox.shrink(),
      _mountedTabs.contains(3)
          ? VehiclesScreen(
              key: const ValueKey('vehicles_tab'),
              user: widget.user,
              refreshSignal: _tabRefreshSignals[3],
            )
          : const SizedBox.shrink(),
    ];

    final body = TweenAnimationBuilder<double>(
      key: ValueKey<int>(_tabIndex),
      tween: Tween<double>(begin: 0.72, end: 1.0),
      duration: const Duration(milliseconds: 95),
      curve: Curves.easeOut,
      builder: (_, opacity, child) => Opacity(opacity: opacity, child: child),
      child: IndexedStack(
        index: _tabIndex,
        children: tabs,
      ),
    );

    return Scaffold(
      backgroundColor: AppColors.canvas,
      appBar: AppBar(
        title: const ParkSpotLogo(markHeight: 26, fontSize: 18),
        actions: [
          Padding(
            padding: const EdgeInsets.only(right: 12),
            child: PopupMenuButton<String>(
              onSelected: (value) {
                if (value == 'history') _switchTab(2, forceRefresh: true);
                if (value == 'vehicles') _switchTab(3);
                if (value == 'signout') _confirmSignOut();
              },
              itemBuilder: (_) => [
                PopupMenuItem(
                  enabled: false,
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        widget.user.namaLengkap,
                        style: const TextStyle(fontWeight: FontWeight.w700, color: AppColors.ink),
                      ),
                      Text(
                        '@${widget.user.username}',
                        style: const TextStyle(fontSize: 12, color: AppColors.ink2),
                      ),
                    ],
                  ),
                ),
                const PopupMenuDivider(),
                const PopupMenuItem(value: 'history', child: Text('Transaction History')),
                const PopupMenuItem(value: 'vehicles', child: Text('Profile & Vehicles')),
                const PopupMenuItem(
                  value: 'signout',
                  child: Text('Sign Out', style: TextStyle(color: AppColors.red, fontWeight: FontWeight.w600)),
                ),
              ],
              child: CircleAvatar(
                radius: 17,
                backgroundColor: AppColors.brandSoft,
                child: Text(
                  Formatters.initials(widget.user.namaLengkap),
                  style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w700, color: AppColors.brand),
                ),
              ),
            ),
          ),
        ],
        bottom: PreferredSize(
          preferredSize: const Size.fromHeight(1),
          child: Container(height: 1, color: AppColors.line),
        ),
      ),
      body: body,
      bottomNavigationBar: Container(
        decoration: const BoxDecoration(
          color: AppColors.surface,
          border: Border(top: BorderSide(color: AppColors.line)),
        ),
        child: NavigationBar(
          selectedIndex: _tabIndex,
          onDestinationSelected: _switchTab,
          backgroundColor: AppColors.surface,
          indicatorColor: AppColors.brandSoft,
          labelBehavior: NavigationDestinationLabelBehavior.alwaysShow,
          height: 66,
          destinations: const [
            NavigationDestination(
              icon: Icon(Icons.home_outlined, color: AppColors.ink2),
              selectedIcon: Icon(Icons.home_rounded, color: AppColors.brand),
              label: 'Home',
            ),
            NavigationDestination(
              icon: Icon(Icons.confirmation_number_outlined, color: AppColors.ink2),
              selectedIcon: Icon(Icons.confirmation_number_rounded, color: AppColors.brand),
              label: 'Ticket',
            ),
            NavigationDestination(
              icon: Icon(Icons.receipt_long_outlined, color: AppColors.ink2),
              selectedIcon: Icon(Icons.receipt_long_rounded, color: AppColors.brand),
              label: 'History',
            ),
            NavigationDestination(
              icon: Icon(Icons.directions_car_outlined, color: AppColors.ink2),
              selectedIcon: Icon(Icons.directions_car_rounded, color: AppColors.brand),
              label: 'Vehicles',
            ),
          ],
        ),
      ),
    );
  }
}
