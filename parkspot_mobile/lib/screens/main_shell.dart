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
        title: const ParkSpotLogo(markHeight: 26, fontSize: 18),
        actions: [
          Padding(
            padding: const EdgeInsets.only(right: 12),
            child: PopupMenuButton<String>(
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
