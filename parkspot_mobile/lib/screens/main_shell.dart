import 'package:flutter/material.dart';
import '../models/parkspot_models.dart';
import '../theme/app_theme.dart';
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

  void _switchTab(int index) {
    if (_tabIndex != index) {
      setState(() => _tabIndex = index);
    }
  }

  Future<void> _confirmSignOut() async {
    final yes = await showDialog<bool>(
      context: context,
      builder: (ctx) => AlertDialog(
        backgroundColor: AppColors.surface,
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
        title: const Text('Sign out?', style: TextStyle(fontSize: 17, fontWeight: FontWeight.w700)),
        content: Text(
          'Sign out from ${widget.user.namaLengkap} (@${widget.user.username})?',
          style: const TextStyle(fontSize: 14, color: AppColors.ink2),
        ),
        actions: [
          TextButton(onPressed: () => Navigator.pop(ctx, false), child: const Text('Cancel')),
          ElevatedButton(
            style: ElevatedButton.styleFrom(minimumSize: const Size(96, 40)),
            onPressed: () => Navigator.pop(ctx, true),
            child: const Text('Sign out'),
          ),
        ],
      ),
    );
    if (yes == true) {
      widget.onSignOut();
    }
  }

  @override
  Widget build(BuildContext context) {
    Widget body;
    switch (_tabIndex) {
      case 1:
        body = TicketScreen(
          key: const ValueKey('ticket_tab'),
          user: widget.user,
          onBookNow: () => _switchTab(0),
        );
        break;
      case 2:
        body = VehiclesScreen(
          key: const ValueKey('vehicles_tab'),
          user: widget.user,
        );
        break;
      default:
        body = HomeScreen(
          key: const ValueKey('home_tab'),
          user: widget.user,
          onOpenTicketTab: () => _switchTab(1),
          onOpenVehiclesTab: () => _switchTab(2),
        );
    }

    return Scaffold(
      backgroundColor: AppColors.canvas,
      appBar: AppBar(
        toolbarHeight: 58,
        titleSpacing: 20,
        title: const ParkSpotLogo(markHeight: 25, fontSize: 18),
        actions: [
          Padding(
            padding: const EdgeInsets.only(right: 16),
            child: PopupMenuButton<String>(
              color: AppColors.surface,
              surfaceTintColor: Colors.transparent,
              elevation: 3,
              shape: RoundedRectangleBorder(
                borderRadius: BorderRadius.circular(10),
                side: const BorderSide(color: AppColors.line),
              ),
              onSelected: (value) {
                if (value == 'vehicles') _switchTab(2);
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
                        style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 14, color: AppColors.ink),
                      ),
                      Text(
                        '@${widget.user.username}',
                        style: const TextStyle(fontSize: 12, color: AppColors.ink2),
                      ),
                    ],
                  ),
                ),
                const PopupMenuDivider(height: 8),
                const PopupMenuItem(value: 'vehicles', child: Text('Profile & Vehicles', style: TextStyle(fontSize: 13))),
                const PopupMenuItem(
                  value: 'signout',
                  child: Text('Sign Out', style: TextStyle(fontSize: 13, color: AppColors.red, fontWeight: FontWeight.w600)),
                ),
              ],
              child: Container(
                width: 34,
                height: 34,
                alignment: Alignment.center,
                decoration: BoxDecoration(
                  color: AppColors.fill,
                  shape: BoxShape.circle,
                  border: Border.all(color: AppColors.line),
                ),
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
        child: SafeArea(
          top: false,
          child: SizedBox(
            height: 60,
            child: Row(
              children: [
                _navItem(0, Icons.home_outlined, Icons.home_rounded, 'Home'),
                _navItem(1, Icons.confirmation_number_outlined, Icons.confirmation_number_rounded, 'Ticket'),
                _navItem(2, Icons.directions_car_outlined, Icons.directions_car_rounded, 'Vehicles'),
              ],
            ),
          ),
        ),
      ),
    );
  }

  Widget _navItem(int index, IconData icon, IconData activeIcon, String label) {
    final active = _tabIndex == index;
    return Expanded(
      child: InkWell(
        onTap: () => _switchTab(index),
        child: Column(
          mainAxisAlignment: MainAxisAlignment.center,
          children: [
            Container(
              height: 2,
              width: 28,
              margin: const EdgeInsets.only(bottom: 7),
              color: active ? AppColors.brand : Colors.transparent,
            ),
            Icon(
              active ? activeIcon : icon,
              size: 21,
              color: active ? AppColors.brand : AppColors.inkMuted,
            ),
            const SizedBox(height: 3),
            Text(
              label,
              style: TextStyle(
                fontSize: 11,
                fontWeight: active ? FontWeight.w700 : FontWeight.w500,
                color: active ? AppColors.brand : AppColors.inkMuted,
              ),
            ),
          ],
        ),
      ),
    );
  }
}
