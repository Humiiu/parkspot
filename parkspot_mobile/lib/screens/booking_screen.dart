import 'package:flutter/material.dart';
import 'package:intl/intl.dart';
import '../models/parkspot_models.dart';
import '../services/api_service.dart';
import '../services/firebase_service.dart';
import '../theme/app_theme.dart';

class BookingScreen extends StatefulWidget {
  final MemberUser user;
  final MallLocation location;
  final VoidCallback onNeedAddVehicle;

  const BookingScreen({
    super.key,
    required this.user,
    required this.location,
    required this.onNeedAddVehicle,
  });

  @override
  State<BookingScreen> createState() => _BookingScreenState();
}

class _BookingScreenState extends State<BookingScreen> {
  final ApiService _api = ApiService();
  final FlutterFirebaseService _fb = FlutterFirebaseService();

  bool _loading = true;
  bool _submitting = false;
  String? _error;

  List<VehicleItem> _vehicles = [];
  VehicleItem? _selectedVehicle;

  DateTime _arrivalTime = DateTime.now().add(const Duration(minutes: 20));
  int _durationHours = 2;

  List<ParkingArea> _areas = [];
  List<ParkingZone> _zones = [];
  Map<String, ParkingSlot> _scheduleSlots = {};
  String? _selectedZoneId;
  String? _selectedSlotId;
  String? _recommendedSlotId;
  String? _recommendedZoneId;
  int _bufferMinutes = 30;
  int _bookingFee = 5000;

  @override
  void initState() {
    super.initState();
    _bufferMinutes = widget.location.bufferBookingMenit;
    _bookingFee = widget.location.tarifBookingMobil;
    _loadAll();
  }

  Future<void> _loadAll() async {
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      final vehicles = await _api.getUserVehicles(widget.user.idUser);
      if (!mounted) return;
      setState(() {
        _vehicles = vehicles;
        if (_selectedVehicle == null && vehicles.isNotEmpty) {
          _selectedVehicle = vehicles.first;
        }
      });
      await _loadAvailability();
    } on ApiException catch (e) {
      if (mounted) setState(() => _error = e.message);
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  Future<void> _loadAvailability() async {
    final vehicleType = _selectedVehicle?.jenisKendaraan ?? 'mobil';
    try {
      final data = await _api.getLocationSlots(
        idLokasi: widget.location.idLokasi,
        waktuMulaiIso: _arrivalTime.toIso8601String(),
        durasiJam: _durationHours,
        jenis: vehicleType,
      );
      if (!mounted) return;

      final zones = data['zones'] as List<ParkingZone>;
      final slots = data['slots'] as List<ParkingSlot>;
      final recSlot = data['recommended_slot'] as String?;
      final recZone = data['recommended_zone'] as String?;
      final tariff = data['tariff'] as Map<String, dynamic>;

      setState(() {
        _areas = data['areas'] as List<ParkingArea>;
        _zones = zones;
        _scheduleSlots = {for (final s in slots) s.idSlot: s};
        _recommendedSlotId = recSlot;
        _recommendedZoneId = recZone;
        _bufferMinutes = (data['buffer_booking_menit'] as int?) ?? 30;
        _bookingFee = (tariff['tarif_booking_awal'] as num?)?.toInt() ??
            (vehicleType == 'motor' ? widget.location.tarifBookingMotor : widget.location.tarifBookingMobil);

        if (_selectedZoneId == null || !zones.any((z) => z.idZona == _selectedZoneId)) {
          _selectedZoneId = recZone ?? (zones.isNotEmpty ? zones.first.idZona : null);
        }
        if (_selectedSlotId == null && recSlot != null) {
          _selectedSlotId = recSlot;
        }
      });
    } on ApiException catch (e) {
      if (mounted) setState(() => _error = e.message);
    }
  }

  void _pickNearestSlot() {
    if (_recommendedSlotId == null) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('No available slots for this time window.')),
      );
      return;
    }
    setState(() {
      if (_recommendedZoneId != null) {
        _selectedZoneId = _recommendedZoneId;
      }
      _selectedSlotId = _recommendedSlotId;
    });
  }

  Future<void> _pickArrivalDateTime() async {
    final now = DateTime.now();
    final pickedDate = await showDatePicker(
      context: context,
      initialDate: _arrivalTime.isBefore(now) ? now : _arrivalTime,
      firstDate: now,
      lastDate: now.add(const Duration(days: 7)),
    );
    if (pickedDate == null || !mounted) return;

    final pickedTime = await showTimePicker(
      context: context,
      initialTime: TimeOfDay.fromDateTime(_arrivalTime),
    );
    if (pickedTime == null || !mounted) return;

    setState(() {
      _arrivalTime = DateTime(
        pickedDate.year,
        pickedDate.month,
        pickedDate.day,
        pickedTime.hour,
        pickedTime.minute,
      );
      _selectedSlotId = null;
    });
    await _loadAvailability();
  }

  Future<void> _confirmBooking() async {
    if (_selectedVehicle == null) {
      widget.onNeedAddVehicle();
      return;
    }
    setState(() {
      _submitting = true;
      _error = null;
    });

    try {
      await _api.createBooking(
        idLokasi: widget.location.idLokasi,
        idUser: widget.user.idUser,
        platNomor: _selectedVehicle!.platNomorClean,
        waktuMulaiIso: _arrivalTime.toIso8601String(),
        durasiJam: _durationHours,
        idSlot: _selectedSlotId,
        jenisKendaraan: _selectedVehicle!.jenisKendaraan,
      );
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('Slot booked. Complete QRIS payment on your ticket.')),
      );
      Navigator.pop(context, true);
    } on ApiException catch (e) {
      if (mounted) setState(() => _error = e.message);
    } finally {
      if (mounted) setState(() => _submitting = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final endTime = _arrivalTime.add(Duration(hours: _durationHours));
    final bufferEnd = endTime.add(Duration(minutes: _bufferMinutes));

    return Scaffold(
      backgroundColor: AppColors.canvas,
      appBar: AppBar(
        title: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(widget.location.namaLokasi, maxLines: 1, overflow: TextOverflow.ellipsis),
            Text(
              'Reserve parking slot',
              style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w400, color: AppColors.ink2),
            ),
          ],
        ),
        bottom: PreferredSize(
          preferredSize: const Size.fromHeight(1),
          child: Container(height: 1, color: AppColors.line),
        ),
      ),
      body: _loading
          ? const Center(child: CircularProgressIndicator(color: AppColors.brand))
          : Column(
              children: [
                Expanded(
                  child: ListView(
                    padding: const EdgeInsets.fromLTRB(20, 18, 20, 28),
                    children: [
                      if (_error != null) ...[
                        InlineAlert(message: _error!),
                        const SizedBox(height: 16),
                      ],

                      // Vehicle selector
                      const Text(
                        'Vehicle',
                        style: TextStyle(fontSize: 13, fontWeight: FontWeight.w700, color: AppColors.ink),
                      ),
                      const SizedBox(height: 8),
                      if (_vehicles.isEmpty)
                        Container(
                          padding: const EdgeInsets.all(14),
                          decoration: BoxDecoration(
                            color: AppColors.surfaceSubtle,
                            borderRadius: BorderRadius.circular(8),
                            border: Border.all(color: AppColors.line),
                          ),
                          child: Row(
                            children: [
                              const Expanded(
                                child: Text(
                                  'Add a license plate before booking.',
                                  style: TextStyle(fontSize: 13, color: AppColors.ink2),
                                ),
                              ),
                              const SizedBox(width: 10),
                              OutlinedButton(
                                style: OutlinedButton.styleFrom(
                                  minimumSize: const Size(100, 36),
                                  padding: const EdgeInsets.symmetric(horizontal: 12),
                                ),
                                onPressed: widget.onNeedAddVehicle,
                                child: const Text('Add plate'),
                              ),
                            ],
                          ),
                        )
                      else
                        SingleChildScrollView(
                          scrollDirection: Axis.horizontal,
                          child: Row(
                            children: _vehicles.map((v) {
                              final active = _selectedVehicle?.platNomorClean == v.platNomorClean;
                              return Padding(
                                padding: const EdgeInsets.only(right: 8),
                                child: InkWell(
                                  onTap: () async {
                                    setState(() {
                                      _selectedVehicle = v;
                                      _selectedSlotId = null;
                                    });
                                    await _loadAvailability();
                                  },
                                  borderRadius: BorderRadius.circular(8),
                                  child: Container(
                                    padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 9),
                                    decoration: BoxDecoration(
                                      color: active ? AppColors.brandSoft : AppColors.surface,
                                      borderRadius: BorderRadius.circular(8),
                                      border: Border.all(
                                        color: active ? AppColors.brand : AppColors.lineStrong,
                                        width: active ? 1.5 : 1,
                                      ),
                                    ),
                                    child: Row(
                                      mainAxisSize: MainAxisSize.min,
                                      children: [
                                        Text(
                                          v.platFormatted,
                                          style: AppTheme.mono(
                                            fontSize: 13,
                                            color: active ? AppColors.brand : AppColors.ink,
                                          ),
                                        ),
                                        const SizedBox(width: 6),
                                        Text(
                                          v.typeLabel,
                                          style: const TextStyle(fontSize: 11, color: AppColors.ink2),
                                        ),
                                      ],
                                    ),
                                  ),
                                ),
                              );
                            }).toList(),
                          ),
                        ),

                      const SizedBox(height: 18),
                      const Divider(height: 1, color: AppColors.line),
                      const SizedBox(height: 18),

                      // Time-first schedule
                      const Text(
                        'Arrival & duration',
                        style: TextStyle(fontSize: 13, fontWeight: FontWeight.w700, color: AppColors.ink),
                      ),
                      const SizedBox(height: 8),
                      InkWell(
                        onTap: _pickArrivalDateTime,
                        borderRadius: BorderRadius.circular(8),
                        child: Container(
                          padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 12),
                          decoration: BoxDecoration(
                            borderRadius: BorderRadius.circular(8),
                            border: Border.all(color: AppColors.lineStrong),
                          ),
                          child: Row(
                            children: [
                              const Icon(Icons.schedule_rounded, size: 18, color: AppColors.brand),
                              const SizedBox(width: 10),
                              Expanded(
                                child: Text(
                                  '${DateFormat('dd MMM yyyy, HH:mm').format(_arrivalTime)} WIB',
                                  style: AppTheme.mono(fontSize: 13),
                                ),
                              ),
                              const Text(
                                'Change',
                                style: TextStyle(fontSize: 12, fontWeight: FontWeight.w700, color: AppColors.brand2),
                              ),
                            ],
                          ),
                        ),
                      ),
                      const SizedBox(height: 10),

                      // Clean segmented duration selector (no Material ChoiceChips)
                      Row(
                        children: [1, 2, 3, 4, 6].map((hr) {
                          final active = _durationHours == hr;
                          return Expanded(
                            child: Padding(
                              padding: EdgeInsets.only(right: hr == 6 ? 0 : 6),
                              child: InkWell(
                                onTap: () async {
                                  setState(() {
                                    _durationHours = hr;
                                    _selectedSlotId = null;
                                  });
                                  await _loadAvailability();
                                },
                                borderRadius: BorderRadius.circular(7),
                                child: Container(
                                  height: 38,
                                  alignment: Alignment.center,
                                  decoration: BoxDecoration(
                                    color: active ? AppColors.brandSoft : AppColors.surface,
                                    borderRadius: BorderRadius.circular(7),
                                    border: Border.all(
                                      color: active ? AppColors.brand : AppColors.lineStrong,
                                      width: active ? 1.5 : 1,
                                    ),
                                  ),
                                  child: Text(
                                    '${hr}h',
                                    style: AppTheme.mono(
                                      fontSize: 13,
                                      fontWeight: active ? FontWeight.w700 : FontWeight.w500,
                                      color: active ? AppColors.brand : AppColors.ink2,
                                    ),
                                  ),
                                ),
                              ),
                            ),
                          );
                        }).toList(),
                      ),
                      const SizedBox(height: 8),
                      Text(
                        'Window ${DateFormat('HH:mm').format(_arrivalTime)} - ${DateFormat('HH:mm').format(endTime)} WIB (reserved until ${DateFormat('HH:mm').format(bufferEnd)} incl. ${_bufferMinutes}m buffer)',
                        style: const TextStyle(fontSize: 12, color: AppColors.inkMuted),
                      ),

                      const SizedBox(height: 18),
                      const Divider(height: 1, color: AppColors.line),
                      const SizedBox(height: 16),

                      // Parking Map header + Nearest slot action
                      Row(
                        mainAxisAlignment: MainAxisAlignment.spaceBetween,
                        children: [
                          const Text(
                            'Parking map',
                            style: TextStyle(fontSize: 13, fontWeight: FontWeight.w700, color: AppColors.ink),
                          ),
                          InkWell(
                            onTap: _pickNearestSlot,
                            borderRadius: BorderRadius.circular(6),
                            child: Padding(
                              padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 4),
                              child: Row(
                                mainAxisSize: MainAxisSize.min,
                                children: const [
                                  Icon(Icons.near_me_rounded, size: 14, color: AppColors.brand2),
                                  SizedBox(width: 4),
                                  Text(
                                    'Pick nearest slot',
                                    style: TextStyle(fontSize: 12, fontWeight: FontWeight.w700, color: AppColors.brand2),
                                  ),
                                ],
                              ),
                            ),
                          ),
                        ],
                      ),
                      const SizedBox(height: 10),

                      // Flat underline zone tabs
                      if (_zones.isNotEmpty)
                        Container(
                          decoration: const BoxDecoration(
                            border: Border(bottom: BorderSide(color: AppColors.line)),
                          ),
                          child: SingleChildScrollView(
                            scrollDirection: Axis.horizontal,
                            child: Row(
                              children: _zones.map((z) {
                                final active = z.idZona == _selectedZoneId;
                                final areaName = _areas
                                    .where((a) => a.idArea == z.idArea)
                                    .map((a) => a.namaArea)
                                    .firstOrNull;
                                final title = areaName != null ? '${z.namaZona} ($areaName)' : z.namaZona;
                                return Padding(
                                  padding: const EdgeInsets.only(right: 18),
                                  child: GestureDetector(
                                    onTap: () => setState(() => _selectedZoneId = z.idZona),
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
                                        title,
                                        style: TextStyle(
                                          fontSize: 13,
                                          fontWeight: active ? FontWeight.w700 : FontWeight.w500,
                                          color: active ? AppColors.brand : AppColors.ink2,
                                        ),
                                      ),
                                    ),
                                  ),
                                );
                              }).toList(),
                            ),
                          ),
                        ),
                      const SizedBox(height: 14),

                      // Real-time Firebase StreamBuilder: iconic 2x6 vertical bay layout with center LANE
                      StreamBuilder<Map<String, ParkingSlot>>(
                        stream: _fb.streamLocationSlots(widget.location.idLokasi),
                        builder: (context, snapshot) {
                          final liveMap = snapshot.data ?? {};
                          final merged = <ParkingSlot>[];
                          final source = _scheduleSlots.isNotEmpty ? _scheduleSlots : liveMap;

                          int freeCount = 0;
                          int bookedCount = 0;
                          int occupiedCount = 0;

                          for (final slot in source.values) {
                            if (_selectedZoneId != null && slot.idZona != _selectedZoneId) {
                              continue;
                            }
                            final live = liveMap[slot.idSlot];
                            var status = live?.statusLampu ?? slot.statusLampu;
                            if (slot.statusLampu == 'oranye' && status == 'hijau') {
                              status = 'oranye';
                            }
                            if (status == 'hijau') {
                              freeCount++;
                            } else if (status == 'oranye') {
                              bookedCount++;
                            } else {
                              occupiedCount++;
                            }
                            merged.add(slot.copyWith(statusLampu: status));
                          }
                          merged.sort((a, b) => a.posisiGrid.compareTo(b.posisiGrid));

                          if (merged.isEmpty) {
                            return const Padding(
                              padding: EdgeInsets.symmetric(vertical: 28),
                              child: Center(
                                child: Text('No slots in this zone.', style: TextStyle(color: AppColors.ink2)),
                              ),
                            );
                          }

                          final leftCol = merged.take(6).toList();
                          final rightCol = merged.skip(6).take(6).toList();

                          return Column(
                            children: [
                              // Compact 3-color legend with live counts (matches guest/denah.blade.php)
                              Row(
                                mainAxisAlignment: MainAxisAlignment.spaceBetween,
                                children: [
                                  _legendBox(AppColors.greenBg, AppColors.greenBorder, 'Available ($freeCount)'),
                                  _legendBox(AppColors.orangeBg, AppColors.orangeBorder, 'Booked ($bookedCount)'),
                                  _legendBox(AppColors.redBg, AppColors.redBorder, 'Occupied ($occupiedCount)'),
                                ],
                              ),
                              const SizedBox(height: 14),

                              // 2 columns x 6 rows + vertical LANE bar in center
                              IntrinsicHeight(
                                child: Row(
                                  crossAxisAlignment: CrossAxisAlignment.stretch,
                                  children: [
                                    Expanded(
                                      child: Column(
                                        children: leftCol
                                            .map((s) => Padding(
                                                  padding: const EdgeInsets.only(bottom: 9),
                                                  child: _buildSlotBay(s),
                                                ))
                                            .toList(),
                                      ),
                                    ),
                                    Container(
                                      width: 36,
                                      margin: const EdgeInsets.only(left: 10, right: 10, bottom: 9),
                                      decoration: BoxDecoration(
                                        color: AppColors.surfaceSubtle,
                                        borderRadius: BorderRadius.circular(8),
                                        border: Border.all(color: AppColors.line),
                                      ),
                                      child: const Center(
                                        child: RotatedBox(
                                          quarterTurns: 3,
                                          child: Text(
                                            'LANE',
                                            style: TextStyle(
                                              fontSize: 11,
                                              fontWeight: FontWeight.w600,
                                              letterSpacing: 3,
                                              color: AppColors.inkMuted,
                                            ),
                                          ),
                                        ),
                                      ),
                                    ),
                                    Expanded(
                                      child: Column(
                                        children: rightCol
                                            .map((s) => Padding(
                                                  padding: const EdgeInsets.only(bottom: 9),
                                                  child: _buildSlotBay(s),
                                                ))
                                            .toList(),
                                      ),
                                    ),
                                  ],
                                ),
                              ),
                            ],
                          );
                        },
                      ),
                    ],
                  ),
                ),

                // Clean bottom checkout bar
                Container(
                  padding: const EdgeInsets.fromLTRB(20, 12, 20, 14),
                  decoration: const BoxDecoration(
                    color: AppColors.surface,
                    border: Border(top: BorderSide(color: AppColors.line)),
                  ),
                  child: SafeArea(
                    top: false,
                    child: Row(
                      children: [
                        Expanded(
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            mainAxisSize: MainAxisSize.min,
                            children: [
                              Text(
                                _selectedSlotId != null ? 'Slot $_selectedSlotId (1st hr fee)' : 'Tap an available slot',
                                style: const TextStyle(fontSize: 12, color: AppColors.ink2),
                              ),
                              const SizedBox(height: 2),
                              Text(
                                Formatters.rupiah(_bookingFee),
                                style: AppTheme.mono(fontSize: 19, color: AppColors.brand),
                              ),
                            ],
                          ),
                        ),
                        const SizedBox(width: 14),
                        SizedBox(
                          width: 156,
                          child: ElevatedButton(
                            onPressed: (_submitting || _vehicles.isEmpty || _selectedSlotId == null)
                                ? null
                                : _confirmBooking,
                            child: _submitting
                                ? const SizedBox(
                                    height: 18,
                                    width: 18,
                                    child: CircularProgressIndicator(strokeWidth: 2, color: Colors.white),
                                  )
                                : const Text('Confirm Booking'),
                          ),
                        ),
                      ],
                    ),
                  ),
                ),
              ],
            ),
    );
  }

  Widget _buildSlotBay(ParkingSlot slot) {
    final isSelected = _selectedSlotId == slot.idSlot;
    final isRecommended = _recommendedSlotId == slot.idSlot;

    Color bg;
    Color border;
    Color text;
    String label;

    if (slot.isAvailable) {
      bg = isSelected ? AppColors.brand : AppColors.greenBg;
      border = isSelected ? AppColors.brand : AppColors.greenBorder;
      text = isSelected ? Colors.white : AppColors.greenText;
      label = isSelected ? 'Selected' : (isRecommended ? 'Nearest' : 'Available');
    } else if (slot.isBooked) {
      bg = AppColors.orangeBg;
      border = AppColors.orangeBorder;
      text = AppColors.orangeText;
      label = 'Booked';
    } else {
      bg = AppColors.redBg;
      border = AppColors.redBorder;
      text = AppColors.redText;
      label = 'Occupied';
    }

    return InkWell(
      onTap: slot.isAvailable ? () => setState(() => _selectedSlotId = slot.idSlot) : null,
      borderRadius: BorderRadius.circular(8),
      child: Container(
        height: 58,
        padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 8),
        decoration: BoxDecoration(
          color: bg,
          borderRadius: BorderRadius.circular(8),
          border: Border.all(color: border, width: 1.5),
        ),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          mainAxisAlignment: MainAxisAlignment.spaceBetween,
          children: [
            Row(
              mainAxisAlignment: MainAxisAlignment.spaceBetween,
              children: [
                Text(
                  slot.kodeSlot,
                  style: AppTheme.mono(
                    fontSize: 14,
                    color: isSelected ? Colors.white : AppColors.ink,
                  ),
                ),
                if (isSelected)
                  Container(
                    padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 1),
                    decoration: BoxDecoration(
                      color: Colors.white.withValues(alpha: 0.2),
                      borderRadius: BorderRadius.circular(4),
                    ),
                    child: const Text('You', style: TextStyle(fontSize: 10, fontWeight: FontWeight.w700, color: Colors.white)),
                  ),
              ],
            ),
            Text(
              label,
              style: TextStyle(fontSize: 11, fontWeight: FontWeight.w600, color: text),
            ),
          ],
        ),
      ),
    );
  }

  Widget _legendBox(Color bg, Color border, String label) {
    return Row(
      mainAxisSize: MainAxisSize.min,
      children: [
        Container(
          width: 11,
          height: 11,
          decoration: BoxDecoration(
            color: bg,
            borderRadius: BorderRadius.circular(3),
            border: Border.all(color: border, width: 1.2),
          ),
        ),
        const SizedBox(width: 5),
        Text(label, style: const TextStyle(fontSize: 11, fontWeight: FontWeight.w500, color: AppColors.ink2)),
      ],
    );
  }
}
