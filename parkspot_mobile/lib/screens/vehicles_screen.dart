import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import '../models/parkspot_models.dart';
import '../services/api_service.dart';
import '../theme/app_theme.dart';

class VehiclesScreen extends StatefulWidget {
  final MemberUser user;

  const VehiclesScreen({super.key, required this.user});

  @override
  State<VehiclesScreen> createState() => _VehiclesScreenState();
}

class _VehiclesScreenState extends State<VehiclesScreen> {
  final ApiService _api = ApiService();

  bool _loading = true;
  String? _error;
  List<VehicleItem> _vehicles = [];

  @override
  void initState() {
    super.initState();
    _loadVehicles();
  }

  Future<void> _loadVehicles() async {
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      final list = await _api.getUserVehicles(widget.user.idUser);
      if (mounted) setState(() => _vehicles = list);
    } on ApiException catch (e) {
      if (mounted) setState(() => _error = e.message);
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  Future<void> _openAddVehicleSheet() async {
    final addedMessage = await showModalBottomSheet<String>(
      context: context,
      isScrollControlled: true,
      backgroundColor: AppColors.surface,
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(16)),
      ),
      builder: (_) => _AddVehicleSheet(api: _api, idUser: widget.user.idUser),
    );

    if (addedMessage != null && mounted) {
      await _loadVehicles();
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(addedMessage)));
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    return RefreshIndicator(
      color: AppColors.brand,
      onRefresh: _loadVehicles,
      child: ListView(
        padding: const EdgeInsets.fromLTRB(20, 20, 20, 28),
        children: [
          // Clean flat profile row
          Row(
            children: [
              Container(
                width: 48,
                height: 48,
                alignment: Alignment.center,
                decoration: BoxDecoration(
                  color: AppColors.brandSoft,
                  shape: BoxShape.circle,
                ),
                child: Text(
                  Formatters.initials(widget.user.namaLengkap),
                  style: const TextStyle(fontSize: 16, fontWeight: FontWeight.w700, color: AppColors.brand),
                ),
              ),
              const SizedBox(width: 14),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      widget.user.namaLengkap,
                      style: const TextStyle(fontSize: 18, fontWeight: FontWeight.w700, color: AppColors.ink),
                    ),
                    const SizedBox(height: 2),
                    Text(
                      '@${widget.user.username}  ${widget.user.email}',
                      style: const TextStyle(fontSize: 13, color: AppColors.ink2),
                      overflow: TextOverflow.ellipsis,
                    ),
                  ],
                ),
              ),
            ],
          ),
          const SizedBox(height: 20),
          const Divider(height: 1, color: AppColors.line),
          const SizedBox(height: 20),

          Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              Text(
                'Registered vehicles (${_vehicles.length})',
                style: const TextStyle(fontSize: 14, fontWeight: FontWeight.w700, color: AppColors.ink),
              ),
              InkWell(
                onTap: _openAddVehicleSheet,
                borderRadius: BorderRadius.circular(6),
                child: Container(
                  padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 7),
                  decoration: BoxDecoration(
                    color: AppColors.brand,
                    borderRadius: BorderRadius.circular(7),
                  ),
                  child: const Text(
                    '+ Add vehicle',
                    style: TextStyle(fontSize: 12, fontWeight: FontWeight.w600, color: Colors.white),
                  ),
                ),
              ),
            ],
          ),
          const SizedBox(height: 12),

          if (_error != null) ...[
            InlineAlert(message: _error!),
            const SizedBox(height: 12),
          ],

          const Divider(height: 1, color: AppColors.line),

          if (_loading && _vehicles.isEmpty)
            const Padding(
              padding: EdgeInsets.symmetric(vertical: 40),
              child: Center(child: CircularProgressIndicator(color: AppColors.brand)),
            )
          else if (_vehicles.isEmpty)
            Padding(
              padding: const EdgeInsets.symmetric(vertical: 32),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.stretch,
                children: [
                  const Text(
                    'No vehicles registered yet',
                    style: TextStyle(fontSize: 16, fontWeight: FontWeight.w700),
                  ),
                  const SizedBox(height: 4),
                  const Text(
                    'Register a license plate to start booking slots, or join a family plate with a 6-character code.',
                    style: TextStyle(fontSize: 13, color: AppColors.ink2, height: 1.45),
                  ),
                  const SizedBox(height: 16),
                  OutlinedButton(
                    onPressed: _openAddVehicleSheet,
                    child: const Text('Add your first vehicle'),
                  ),
                ],
              ),
            )
          else
            ..._vehicles.map(_buildVehicleRow),

          const SizedBox(height: 20),
          const Text(
            'Up to 2 family accounts can share one license plate. If your plate was previously claimed by another account, bring your vehicle registration (STNK) to Admin for an ownership reset.',
            style: TextStyle(fontSize: 12, color: AppColors.inkMuted, height: 1.5),
          ),
        ],
      ),
    );
  }

  Widget _buildVehicleRow(VehicleItem v) {
    return Column(
      children: [
        Padding(
          padding: const EdgeInsets.symmetric(vertical: 16),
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
                        Text(v.platFormatted, style: AppTheme.mono(fontSize: 18)),
                        const SizedBox(height: 3),
                        Text(
                          v.warna.isNotEmpty ? '${v.typeLabel} · ${v.warna}' : v.typeLabel,
                          style: const TextStyle(fontSize: 13, color: AppColors.ink2),
                        ),
                      ],
                    ),
                  ),
                  Container(
                    padding: const EdgeInsets.symmetric(horizontal: 9, vertical: 4),
                    decoration: BoxDecoration(
                      color: v.isOwner ? AppColors.brandSoft : AppColors.fill,
                      borderRadius: BorderRadius.circular(6),
                    ),
                    child: Text(
                      v.isOwner ? 'Primary owner' : 'Family',
                      style: TextStyle(
                        fontSize: 11,
                        fontWeight: FontWeight.w600,
                        color: v.isOwner ? AppColors.brand : AppColors.ink2,
                      ),
                    ),
                  ),
                ],
              ),
              if (v.kodeKeluarga.isNotEmpty) ...[
                const SizedBox(height: 12),
                Container(
                  padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 9),
                  decoration: BoxDecoration(
                    color: AppColors.surfaceSubtle,
                    borderRadius: BorderRadius.circular(8),
                    border: Border.all(color: AppColors.line),
                  ),
                  child: Row(
                    children: [
                      Expanded(
                        child: Row(
                          children: [
                            const Text('Family code  ', style: TextStyle(fontSize: 12, color: AppColors.ink2)),
                            Text(
                              v.kodeKeluarga,
                              style: AppTheme.mono(fontSize: 14, color: AppColors.brand, letterSpacing: 1.4),
                            ),
                          ],
                        ),
                      ),
                      InkWell(
                        onTap: () {
                          Clipboard.setData(ClipboardData(text: v.kodeKeluarga));
                          ScaffoldMessenger.of(context).showSnackBar(
                            SnackBar(content: Text('Copied family code ${v.kodeKeluarga}')),
                          );
                        },
                        child: const Padding(
                          padding: EdgeInsets.symmetric(horizontal: 4, vertical: 2),
                          child: Row(
                            mainAxisSize: MainAxisSize.min,
                            children: [
                              Icon(Icons.copy_rounded, size: 14, color: AppColors.brand2),
                              SizedBox(width: 4),
                              Text('Copy', style: TextStyle(fontSize: 12, fontWeight: FontWeight.w600, color: AppColors.brand2)),
                            ],
                          ),
                        ),
                      ),
                    ],
                  ),
                ),
              ],
              if (v.linkedMembers.isNotEmpty) ...[
                const SizedBox(height: 8),
                Text(
                  'Linked (${v.linkedCount}/2): ${v.linkedMembers.map((m) => m.namaLengkap).join(', ')}',
                  style: const TextStyle(fontSize: 12, color: AppColors.inkMuted),
                ),
              ],
            ],
          ),
        ),
        const Divider(height: 1, color: AppColors.line),
      ],
    );
  }
}

class _AddVehicleSheet extends StatefulWidget {
  final ApiService api;
  final String idUser;

  const _AddVehicleSheet({required this.api, required this.idUser});

  @override
  State<_AddVehicleSheet> createState() => _AddVehicleSheetState();
}

class _AddVehicleSheetState extends State<_AddVehicleSheet> {
  bool _isJoinMode = false;
  bool _submitting = false;
  String? _error;

  final _plateCtrl = TextEditingController();
  final _colorCtrl = TextEditingController();
  final _familyCodeCtrl = TextEditingController();
  String _vehicleType = 'mobil';

  @override
  void dispose() {
    _plateCtrl.dispose();
    _colorCtrl.dispose();
    _familyCodeCtrl.dispose();
    super.dispose();
  }

  Future<void> _submit() async {
    if (_plateCtrl.text.trim().length < 4) {
      setState(() => _error = 'Enter a valid license plate.');
      return;
    }
    if (_isJoinMode && _familyCodeCtrl.text.trim().length < 6) {
      setState(() => _error = 'Enter the 6-character family code.');
      return;
    }

    setState(() {
      _submitting = true;
      _error = null;
    });

    try {
      final msg = await widget.api.addOrJoinVehicle(
        idUser: widget.idUser,
        platNomor: _plateCtrl.text,
        jenisKendaraan: _vehicleType,
        warna: _colorCtrl.text,
        kodeKeluarga: _isJoinMode ? _familyCodeCtrl.text : null,
      );
      if (mounted) Navigator.pop(context, msg);
    } on ApiException catch (e) {
      if (mounted) setState(() => _error = e.message);
    } finally {
      if (mounted) setState(() => _submitting = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final bottomInset = MediaQuery.of(context).viewInsets.bottom;
    return SafeArea(
      child: Padding(
        padding: EdgeInsets.fromLTRB(20, 14, 20, 20 + bottomInset),
        child: SingleChildScrollView(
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
              const Text('Add vehicle', style: TextStyle(fontSize: 18, fontWeight: FontWeight.w700)),
              const SizedBox(height: 14),
              Container(
                decoration: const BoxDecoration(
                  border: Border(bottom: BorderSide(color: AppColors.line)),
                ),
                child: Row(
                  children: [
                    _tab('Register plate', !_isJoinMode, () => setState(() { _isJoinMode = false; _error = null; })),
                    const SizedBox(width: 22),
                    _tab('Join family code', _isJoinMode, () => setState(() { _isJoinMode = true; _error = null; })),
                  ],
                ),
              ),
              const SizedBox(height: 16),
              if (_error != null) ...[
                InlineAlert(message: _error!),
                const SizedBox(height: 14),
              ],
              LabeledField(
                label: 'License plate',
                controller: _plateCtrl,
                hint: 'e.g. B 1234 ABC',
                textCapitalization: TextCapitalization.characters,
                style: AppTheme.mono(fontSize: 15),
              ),
              const SizedBox(height: 14),
              if (!_isJoinMode) ...[
                Row(
                  children: [
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          const Text('Vehicle type', style: TextStyle(fontSize: 13, fontWeight: FontWeight.w600)),
                          const SizedBox(height: 6),
                          Row(
                            children: [
                              _typeOption('Car', 'mobil'),
                              const SizedBox(width: 8),
                              _typeOption('Motor', 'motor'),
                            ],
                          ),
                        ],
                      ),
                    ),
                    const SizedBox(width: 12),
                    Expanded(
                      child: LabeledField(
                        label: 'Color (optional)',
                        controller: _colorCtrl,
                        hint: 'e.g. Black',
                        textCapitalization: TextCapitalization.words,
                      ),
                    ),
                  ],
                ),
              ] else ...[
                LabeledField(
                  label: 'Family code (6 characters)',
                  controller: _familyCodeCtrl,
                  hint: 'Enter code from owner',
                  textCapitalization: TextCapitalization.characters,
                  maxLength: 6,
                  style: AppTheme.mono(fontSize: 15, letterSpacing: 2),
                ),
              ],
              const SizedBox(height: 20),
              ElevatedButton(
                onPressed: _submitting ? null : _submit,
                child: _submitting
                    ? const SizedBox(
                        height: 18,
                        width: 18,
                        child: CircularProgressIndicator(strokeWidth: 2, color: Colors.white),
                      )
                    : Text(_isJoinMode ? 'Join Vehicle' : 'Save Vehicle'),
              ),
            ],
          ),
        ),
      ),
    );
  }

  Widget _typeOption(String label, String value) {
    final active = _vehicleType == value;
    return Expanded(
      child: InkWell(
        onTap: () => setState(() => _vehicleType = value),
        borderRadius: BorderRadius.circular(8),
        child: Container(
          height: 44,
          alignment: Alignment.center,
          decoration: BoxDecoration(
            color: active ? AppColors.brandSoft : AppColors.surface,
            borderRadius: BorderRadius.circular(8),
            border: Border.all(
              color: active ? AppColors.brand : AppColors.lineStrong,
              width: active ? 1.5 : 1,
            ),
          ),
          child: Text(
            label,
            style: TextStyle(
              fontSize: 13,
              fontWeight: active ? FontWeight.w700 : FontWeight.w500,
              color: active ? AppColors.brand : AppColors.ink2,
            ),
          ),
        ),
      ),
    );
  }

  Widget _tab(String label, bool active, VoidCallback onTap) {
    return GestureDetector(
      onTap: onTap,
      behavior: HitTestBehavior.opaque,
      child: Container(
        padding: const EdgeInsets.only(bottom: 9),
        decoration: BoxDecoration(
          border: Border(
            bottom: BorderSide(
              color: active ? AppColors.brand : Colors.transparent,
              width: 2.2,
            ),
          ),
        ),
        child: Text(
          label,
          style: TextStyle(
            fontSize: 13,
            fontWeight: active ? FontWeight.w700 : FontWeight.w500,
            color: active ? AppColors.brand : AppColors.ink2,
          ),
        ),
      ),
    );
  }
}
