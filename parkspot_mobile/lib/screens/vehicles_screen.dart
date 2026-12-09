import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import '../models/parkspot_models.dart';
import '../services/api_service.dart';
import '../theme/app_theme.dart';

class VehiclesScreen extends StatefulWidget {
  final MemberUser user;
  final Listenable? refreshSignal;

  const VehiclesScreen({
    super.key,
    required this.user,
    this.refreshSignal,
  });

  @override
  State<VehiclesScreen> createState() => _VehiclesScreenState();
}

class _VehiclesScreenState extends State<VehiclesScreen> {
  final ApiService _api = ApiService();

  bool _loading = true;
  bool _submitting = false;
  bool _isJoinMode = false;
  String? _busyPlate;
  String? _error;

  List<VehicleItem> _vehicles = [];

  final _plateCtrl = TextEditingController();
  final _colorCtrl = TextEditingController();
  final _familyCodeCtrl = TextEditingController();
  String _vehicleType = 'mobil';

  @override
  void initState() {
    super.initState();
    widget.refreshSignal?.addListener(_onSilentRefresh);
    final cached = _api.peekUserVehicles(widget.user.idUser);
    if (cached != null) {
      _vehicles = cached;
      _loading = false;
      _loadVehicles(silent: true);
    } else {
      _loadVehicles();
    }
  }

  @override
  void dispose() {
    widget.refreshSignal?.removeListener(_onSilentRefresh);
    _plateCtrl.dispose();
    _colorCtrl.dispose();
    _familyCodeCtrl.dispose();
    super.dispose();
  }

  void _onSilentRefresh() {
    _loadVehicles(silent: _vehicles.isNotEmpty);
  }

  Future<void> _loadVehicles({bool silent = false}) async {
    if (!silent) {
      setState(() {
        _loading = true;
        _error = null;
      });
    }
    try {
      final list = await _api.getUserVehicles(widget.user.idUser);
      if (mounted) {
        setState(() {
          _vehicles = list;
          _error = null;
        });
      }
    } on ApiException catch (e) {
      if (mounted && !silent) setState(() => _error = e.message);
    } finally {
      if (mounted && !silent) setState(() => _loading = false);
    }
  }

  Future<void> _submitVehicle() async {
    if (_plateCtrl.text.trim().length < 4) {
      setState(() => _error = 'Please enter a valid license plate.');
      return;
    }
    if (_isJoinMode && _familyCodeCtrl.text.trim().length < 6) {
      setState(() => _error = 'Please enter the 6-character Family Code.');
      return;
    }

    setState(() {
      _submitting = true;
      _error = null;
    });

    try {
      final msg = await _api.addOrJoinVehicle(
        idUser: widget.user.idUser,
        platNomor: _plateCtrl.text,
        jenisKendaraan: _vehicleType,
        warna: _colorCtrl.text,
        kodeKeluarga: _isJoinMode ? _familyCodeCtrl.text : null,
      );
      _plateCtrl.clear();
      _colorCtrl.clear();
      _familyCodeCtrl.clear();
      await _loadVehicles();
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(msg)));
    } on ApiException catch (e) {
      if (mounted) setState(() => _error = e.message);
    } finally {
      if (mounted) setState(() => _submitting = false);
    }
  }

  Future<void> _confirmRemoveMember(VehicleItem v, LinkedMember member) async {
    final confirmed = await showDialog<bool>(
      context: context,
      builder: (ctx) => AlertDialog(
        title: const Text('Remove Family Member?', style: TextStyle(fontSize: 16, fontWeight: FontWeight.w700)),
        content: Text(
          'Remove ${member.namaLengkap} from ${v.platFormatted}? A new Family Code will be generated automatically so the previous code can no longer be used.',
          style: const TextStyle(fontSize: 13, height: 1.45),
        ),
        actions: [
          TextButton(onPressed: () => Navigator.pop(ctx, false), child: const Text('Cancel')),
          TextButton(
            style: TextButton.styleFrom(foregroundColor: AppColors.red),
            onPressed: () => Navigator.pop(ctx, true),
            child: const Text('Remove', style: TextStyle(fontWeight: FontWeight.w700)),
          ),
        ],
      ),
    );
    if (confirmed != true) return;

    setState(() {
      _busyPlate = v.platNomorClean;
      _error = null;
    });
    try {
      final msg = await _api.removeOrLeaveVehicle(
        idUser: widget.user.idUser,
        platNomor: v.platNomorClean,
        targetUserId: member.idUser,
      );
      await _loadVehicles();
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(msg)));
    } on ApiException catch (e) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(content: Text(e.message), backgroundColor: AppColors.red),
        );
      }
    } finally {
      if (mounted) setState(() => _busyPlate = null);
    }
  }

  Future<void> _confirmLeaveVehicle(VehicleItem v) async {
    final confirmed = await showDialog<bool>(
      context: context,
      builder: (ctx) => AlertDialog(
        title: const Text('Leave Shared Vehicle?', style: TextStyle(fontSize: 16, fontWeight: FontWeight.w700)),
        content: Text(
          'Remove ${v.platFormatted} from your account? You will need a valid Family Code from the primary owner to join again.',
          style: const TextStyle(fontSize: 13, height: 1.45),
        ),
        actions: [
          TextButton(onPressed: () => Navigator.pop(ctx, false), child: const Text('Cancel')),
          TextButton(
            style: TextButton.styleFrom(foregroundColor: AppColors.red),
            onPressed: () => Navigator.pop(ctx, true),
            child: const Text('Leave', style: TextStyle(fontWeight: FontWeight.w700)),
          ),
        ],
      ),
    );
    if (confirmed != true) return;

    setState(() {
      _busyPlate = v.platNomorClean;
      _error = null;
    });
    try {
      final msg = await _api.removeOrLeaveVehicle(
        idUser: widget.user.idUser,
        platNomor: v.platNomorClean,
      );
      await _loadVehicles();
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(msg)));
    } on ApiException catch (e) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(content: Text(e.message), backgroundColor: AppColors.red),
        );
      }
    } finally {
      if (mounted) setState(() => _busyPlate = null);
    }
  }

  @override
  Widget build(BuildContext context) {
    return RefreshIndicator(
      color: AppColors.brand,
      onRefresh: _loadVehicles,
      child: ListView(
        padding: const EdgeInsets.fromLTRB(16, 16, 16, 28),
        children: [
          // Member Profile Card (C1 v2)
          Container(
            padding: const EdgeInsets.all(16),
            decoration: BoxDecoration(
              color: AppColors.surface,
              borderRadius: BorderRadius.circular(10),
              border: Border.all(color: AppColors.line),
            ),
            child: Row(
              children: [
                CircleAvatar(
                  radius: 24,
                  backgroundColor: AppColors.brandSoft,
                  child: Text(
                    Formatters.initials(widget.user.namaLengkap),
                    style: const TextStyle(fontWeight: FontWeight.w700, color: AppColors.brand),
                  ),
                ),
                const SizedBox(width: 14),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        widget.user.namaLengkap,
                        style: const TextStyle(fontSize: 16, fontWeight: FontWeight.w700),
                      ),
                      const SizedBox(height: 2),
                      Text(
                        '@${widget.user.username} · ${widget.user.email}',
                        style: const TextStyle(fontSize: 12, color: AppColors.ink2),
                        overflow: TextOverflow.ellipsis,
                      ),
                    ],
                  ),
                ),
              ],
            ),
          ),
          const SizedBox(height: 18),

          Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              const Text(
                'Registered Vehicles',
                style: TextStyle(fontSize: 15, fontWeight: FontWeight.w700, color: AppColors.ink),
              ),
              Text(
                '${_vehicles.length} plate(s)',
                style: const TextStyle(fontSize: 12, color: AppColors.inkMuted),
              ),
            ],
          ),
          const SizedBox(height: 10),

          if (_loading && _vehicles.isEmpty)
            const Padding(
              padding: EdgeInsets.symmetric(vertical: 28),
              child: Center(child: CircularProgressIndicator(color: AppColors.brand)),
            )
          else if (_vehicles.isEmpty)
            Container(
              padding: const EdgeInsets.all(20),
              decoration: BoxDecoration(
                color: AppColors.surface,
                borderRadius: BorderRadius.circular(10),
                border: Border.all(color: AppColors.line),
              ),
              child: const Text(
                'No vehicles linked to your account yet. Register a license plate or join a family vehicle below.',
                style: TextStyle(fontSize: 13, color: AppColors.ink2),
              ),
            )
          else
            ..._vehicles.map(_buildVehicleCard),

          const SizedBox(height: 18),

          // Add or Join Vehicle Form Card
          Container(
            padding: const EdgeInsets.all(16),
            decoration: BoxDecoration(
              color: AppColors.surface,
              borderRadius: BorderRadius.circular(10),
              border: Border.all(color: AppColors.line),
            ),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                const Text(
                  'Add or Share Vehicle',
                  style: TextStyle(fontSize: 15, fontWeight: FontWeight.w700),
                ),
                const SizedBox(height: 10),
                Container(
                  padding: const EdgeInsets.all(4),
                  decoration: BoxDecoration(
                    color: AppColors.fill,
                    borderRadius: BorderRadius.circular(8),
                  ),
                  child: Row(
                    children: [
                      _modeTab('Register Plate', !_isJoinMode, () {
                        setState(() {
                          _isJoinMode = false;
                          _error = null;
                        });
                      }),
                      _modeTab('Join Family Code', _isJoinMode, () {
                        setState(() {
                          _isJoinMode = true;
                          _error = null;
                        });
                      }),
                    ],
                  ),
                ),
                const SizedBox(height: 14),
                if (_error != null) ...[
                  Container(
                    padding: const EdgeInsets.all(10),
                    margin: const EdgeInsets.only(bottom: 12),
                    decoration: BoxDecoration(
                      color: AppColors.redBg,
                      borderRadius: BorderRadius.circular(8),
                      border: const Border(left: BorderSide(color: AppColors.red, width: 4)),
                    ),
                    child: Text(_error!, style: const TextStyle(fontSize: 12, color: AppColors.redText)),
                  ),
                ],
                TextField(
                  controller: _plateCtrl,
                  textCapitalization: TextCapitalization.characters,
                  style: AppTheme.mono(fontSize: 15),
                  decoration: const InputDecoration(
                    labelText: 'License Plate',
                    hintText: 'e.g. B 1234 ABC',
                  ),
                ),
                const SizedBox(height: 12),
                if (!_isJoinMode) ...[
                  Row(
                    children: [
                      Expanded(
                        child: DropdownButtonFormField<String>(
                          initialValue: _vehicleType,
                          decoration: const InputDecoration(labelText: 'Vehicle Type'),
                          items: const [
                            DropdownMenuItem(value: 'mobil', child: Text('Car')),
                            DropdownMenuItem(value: 'motor', child: Text('Motorcycle')),
                          ],
                          onChanged: (v) {
                            if (v != null) setState(() => _vehicleType = v);
                          },
                        ),
                      ),
                      const SizedBox(width: 10),
                      Expanded(
                        child: TextField(
                          controller: _colorCtrl,
                          textCapitalization: TextCapitalization.words,
                          decoration: const InputDecoration(
                            labelText: 'Color (Optional)',
                            hintText: 'e.g. Silver',
                          ),
                        ),
                      ),
                    ],
                  ),
                  const SizedBox(height: 12),
                ] else ...[
                  TextField(
                    controller: _familyCodeCtrl,
                    textCapitalization: TextCapitalization.characters,
                    maxLength: 6,
                    style: AppTheme.mono(fontSize: 15, letterSpacing: 2),
                    decoration: const InputDecoration(
                      labelText: '6-Character Family Code',
                      hintText: 'Enter code from primary owner',
                      counterText: '',
                    ),
                  ),
                  const SizedBox(height: 12),
                ],
                ElevatedButton(
                  onPressed: _submitting ? null : _submitVehicle,
                  child: _submitting
                      ? const SizedBox(
                          height: 18,
                          width: 18,
                          child: CircularProgressIndicator(strokeWidth: 2, color: Colors.white),
                        )
                      : Text(_isJoinMode ? 'Join Vehicle' : 'Register Vehicle'),
                ),
              ],
            ),
          ),

          const SizedBox(height: 14),
          Container(
            padding: const EdgeInsets.all(12),
            decoration: BoxDecoration(
              color: AppColors.fill,
              borderRadius: BorderRadius.circular(8),
            ),
            child: const Text(
              'Each license plate can be linked to up to 2 family accounts. Primary owners can remove family members (rotating the Family Code), and family members can leave anytime when not actively booked or parked. For primary ownership resets, contact Admin with your original STNK.',
              style: TextStyle(fontSize: 12, color: AppColors.ink2, height: 1.45),
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildVehicleCard(VehicleItem v) {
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
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(v.platFormatted, style: AppTheme.mono(fontSize: 16)),
                    const SizedBox(height: 2),
                    Text(
                      v.warna.isNotEmpty ? '${v.typeLabel} · ${v.warna}' : v.typeLabel,
                      style: const TextStyle(fontSize: 12, color: AppColors.ink2),
                    ),
                  ],
                ),
              ),
              Container(
                padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
                decoration: BoxDecoration(
                  color: v.isOwner ? AppColors.brandSoft : AppColors.fill,
                  borderRadius: BorderRadius.circular(99),
                ),
                child: Text(
                  v.isOwner ? 'Primary Owner' : 'Family Member',
                  style: TextStyle(
                    fontSize: 11,
                    fontWeight: FontWeight.w700,
                    color: v.isOwner ? AppColors.brand : AppColors.ink2,
                  ),
                ),
              ),
            ],
          ),
          if (v.kodeKeluarga.isNotEmpty) ...[
            const SizedBox(height: 10),
            const Divider(height: 1, color: AppColors.line),
            const SizedBox(height: 10),
            Row(
              children: [
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      const Text('Family Code (max 2 accounts)', style: TextStyle(fontSize: 11, color: AppColors.inkMuted)),
                      const SizedBox(height: 2),
                      Text(v.kodeKeluarga, style: AppTheme.mono(fontSize: 15, color: AppColors.brand, letterSpacing: 1.5)),
                    ],
                  ),
                ),
                OutlinedButton.icon(
                  style: OutlinedButton.styleFrom(
                    minimumSize: const Size(84, 34),
                    padding: const EdgeInsets.symmetric(horizontal: 12),
                  ),
                  onPressed: () {
                    Clipboard.setData(ClipboardData(text: v.kodeKeluarga));
                    ScaffoldMessenger.of(context).showSnackBar(
                      SnackBar(content: Text('Copied Family Code ${v.kodeKeluarga}')),
                    );
                  },
                  icon: const Icon(Icons.copy_rounded, size: 14),
                  label: const Text('Copy', style: TextStyle(fontSize: 12)),
                ),
              ],
            ),
          ],
          if (v.linkedMembers.isNotEmpty) ...[
            const SizedBox(height: 10),
            const Divider(height: 1, color: AppColors.line),
            const SizedBox(height: 8),
            Text(
              'Linked Accounts (${v.linkedCount}/2)',
              style: const TextStyle(fontSize: 11, fontWeight: FontWeight.w600, color: AppColors.inkMuted),
            ),
            const SizedBox(height: 6),
            ...v.linkedMembers.map((m) {
              final canRemove = v.isOwner && m.peranAkses == 'family';
              final isBusy = _busyPlate == v.platNomorClean;
              return Padding(
                padding: const EdgeInsets.only(bottom: 4),
                child: Row(
                  children: [
                    Expanded(
                      child: Text(
                        '${m.namaLengkap} · ${m.peranAkses == 'owner' ? 'Primary Owner' : 'Family'}',
                        style: const TextStyle(fontSize: 12, color: AppColors.ink2),
                        overflow: TextOverflow.ellipsis,
                      ),
                    ),
                    if (canRemove)
                      TextButton(
                        style: TextButton.styleFrom(
                          foregroundColor: AppColors.red,
                          minimumSize: const Size(0, 28),
                          padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 2),
                          tapTargetSize: MaterialTapTargetSize.shrinkWrap,
                        ),
                        onPressed: isBusy ? null : () => _confirmRemoveMember(v, m),
                        child: Text(
                          isBusy ? 'Removing...' : 'Remove',
                          style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w700),
                        ),
                      ),
                  ],
                ),
              );
            }),
          ],
          if (!v.isOwner) ...[
            const SizedBox(height: 10),
            OutlinedButton.icon(
              style: OutlinedButton.styleFrom(
                minimumSize: const Size.fromHeight(38),
                foregroundColor: AppColors.red,
                side: const BorderSide(color: AppColors.redBorder),
              ),
              onPressed: _busyPlate == v.platNomorClean ? null : () => _confirmLeaveVehicle(v),
              icon: const Icon(Icons.logout_rounded, size: 15),
              label: Text(
                _busyPlate == v.platNomorClean ? 'Leaving...' : 'Leave Vehicle',
                style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w700),
              ),
            ),
          ],
        ],
      ),
    );
  }

  Widget _modeTab(String label, bool active, VoidCallback onTap) {
    return Expanded(
      child: GestureDetector(
        onTap: onTap,
        child: Container(
          padding: const EdgeInsets.symmetric(vertical: 9),
          decoration: BoxDecoration(
            color: active ? AppColors.surface : Colors.transparent,
            borderRadius: BorderRadius.circular(6),
            border: active ? Border.all(color: AppColors.line) : null,
          ),
          child: Text(
            label,
            textAlign: TextAlign.center,
            style: TextStyle(
              fontSize: 12,
              fontWeight: active ? FontWeight.w700 : FontWeight.w500,
              color: active ? AppColors.brand : AppColors.ink2,
            ),
          ),
        ),
      ),
    );
  }
}
