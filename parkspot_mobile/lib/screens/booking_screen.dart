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
  late final Stream<Map<String, ParkingSlot>> _slotStream;

  @override
  void initState() {
    super.initState();
    _bufferMinutes = widget.location.bufferBookingMenit;
    _bookingFee = widget.location.tarifBookingMobil;
    // Cache stream sekali di initState agar tidak putus-nyambung tiap setState/build
    _slotStream = _fb.streamLocationSlots(widget.location.idLokasi);

    // Hydrate instan dari memori bila data sudah pernah dimuat
    final cachedVehicles = _api.peekUserVehicles(widget.user.idUser);
    final cachedSlots = _api.peekLocationSlots(widget.location.idLokasi);
    if (cachedVehicles != null && cachedSlots != null) {
      _vehicles = cachedVehicles;
      _selectedVehicle = cachedVehicles.isNotEmpty ? cachedVehicles.first : null;
      _hydrateAvailabilityFields(cachedSlots, _selectedVehicle?.jenisKendaraan ?? 'mobil');
      _loading = false;
      _loadAll(silent: true);
    } else {
      _loadAll();
    }
  }

  void _hydrateAvailabilityFields(Map<String, dynamic> data, String vehicleType) {
    final zones = data['zones'] as List<ParkingZone>;
    final slots = data['slots'] as List<ParkingSlot>;
    final recSlot = data['recommended_slot'] as String?;
    final recZone = data['recommended_zone'] as String?;
    final tariff = data['tariff'] as Map<String, dynamic>;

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
  }

  Future<void> _loadAll({bool silent = false}) async {
    if (!silent) {
      setState(() {
        _loading = true;
        _error = null;
      });
    }
    try {
      final initialType = _selectedVehicle?.jenisKendaraan ?? 'mobil';
      final results = await Future.wait([
        _api.getUserVehicles(widget.user.idUser),
        _api.getLocationSlots(
          idLokasi: widget.location.idLokasi,
          waktuMulaiIso: _arrivalTime.toIso8601String(),
          durasiJam: _durationHours,
          jenis: initialType,
        ),
      ]);
      if (!mounted) return;

      final vehicles = results[0] as List<VehicleItem>;
      final slotData = results[1] as Map<String, dynamic>;
      final picked = _selectedVehicle ?? (vehicles.isNotEmpty ? vehicles.first : null);

      setState(() {
        _vehicles = vehicles;
        _selectedVehicle = picked;
      });

      if (picked != null && picked.jenisKendaraan != initialType) {
        await _loadAvailability();
      } else {
        _applyAvailabilityData(slotData, initialType);
      }
    } on ApiException catch (e) {
      if (mounted && !silent) setState(() => _error = e.message);
    } finally {
      if (mounted && !silent) setState(() => _loading = false);
    }
  }

  void _applyAvailabilityData(Map<String, dynamic> data, String vehicleType) {
    setState(() {
      _hydrateAvailabilityFields(data, vehicleType);
    });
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
      _applyAvailabilityData(data, vehicleType);
    } on ApiException catch (e) {
      if (mounted) setState(() => _error = e.message);
    }
  }

  void _pickNearestSlot() {
    if (_recommendedSlotId == null) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('No available slots for the selected time window.')),
      );
      return;
    }
    setState(() {
      if (_recommendedZoneId != null) {
        _selectedZoneId = _recommendedZoneId;
      }
      _selectedSlotId = _recommendedSlotId;
    });
    ScaffoldMessenger.of(context).showSnackBar(
      SnackBar(
        content: Text('Selected nearest slot: $_recommendedSlotId'),
        duration: const Duration(seconds: 2),
      ),
    );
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

    final combined = DateTime(
      pickedDate.year,
      pickedDate.month,
      pickedDate.day,
      pickedTime.hour,
      pickedTime.minute,
    );

    setState(() {
      _arrivalTime = combined;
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
        SnackBar(
          content: Text(
            'Booking created! Pay via QRIS within 10 minutes to lock Slot ${_selectedSlotId ?? ''}.',
          ),
        ),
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
        title: Text(widget.location.namaLokasi, maxLines: 1, overflow: TextOverflow.ellipsis),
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
                    padding: const EdgeInsets.fromLTRB(16, 16, 16, 24),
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

                      // 1. Vehicle Picker
                      _sectionCard(
                        title: '1. Select Vehicle',
                        child: _vehicles.isEmpty
                            ? Column(
                                crossAxisAlignment: CrossAxisAlignment.stretch,
                                children: [
                                  const Text(
                                    'You have no registered vehicles yet. Add a license plate first before booking.',
                                    style: TextStyle(fontSize: 13, color: AppColors.ink2),
                                  ),
                                  const SizedBox(height: 12),
                                  OutlinedButton(
                                    onPressed: widget.onNeedAddVehicle,
                                    child: const Text('Add Vehicle'),
                                  ),
                                ],
                              )
                            : Wrap(
                                spacing: 8,
                                runSpacing: 8,
                                children: _vehicles.map((v) {
                                  final active = _selectedVehicle?.platNomorClean == v.platNomorClean;
                                  return InkWell(
                                    onTap: () async {
                                      setState(() {
                                        _selectedVehicle = v;
                                        _selectedSlotId = null;
                                      });
                                      await _loadAvailability();
                                    },
                                    borderRadius: BorderRadius.circular(8),
                                    child: Container(
                                      padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 10),
                                      decoration: BoxDecoration(
                                        color: active ? AppColors.brandSoft : AppColors.surface,
                                        borderRadius: BorderRadius.circular(8),
                                        border: Border.all(
                                          color: active ? AppColors.brand : AppColors.lineStrong,
                                          width: active ? 1.5 : 1,
                                        ),
                                      ),
                                      child: Column(
                                        crossAxisAlignment: CrossAxisAlignment.start,
                                        children: [
                                          Text(v.platFormatted, style: AppTheme.mono(fontSize: 13, color: AppColors.ink)),
                                          Text(
                                            v.typeLabel,
                                            style: const TextStyle(fontSize: 11, color: AppColors.ink2),
                                          ),
                                        ],
                                      ),
                                    ),
                                  );
                                }).toList(),
                              ),
                      ),
                      const SizedBox(height: 14),

                      // 2. Time-First Schedule + Buffer 30 min
                      _sectionCard(
                        title: '2. Arrival Time & Duration',
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            InkWell(
                              onTap: _pickArrivalDateTime,
                              borderRadius: BorderRadius.circular(8),
                              child: Container(
                                padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 12),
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
                                        '${DateFormat('dd MMM yyyy · HH:mm').format(_arrivalTime)} WIB',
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
                            const SizedBox(height: 12),
                            const Text('Duration', style: TextStyle(fontSize: 12, color: AppColors.ink2)),
                            const SizedBox(height: 6),
                            Wrap(
                              spacing: 8,
                              children: [1, 2, 3, 4, 6].map((hr) {
                                final active = _durationHours == hr;
                                return ChoiceChip(
                                  label: Text('$hr hr'),
                                  selected: active,
                                  selectedColor: AppColors.brandSoft,
                                  side: BorderSide(color: active ? AppColors.brand : AppColors.lineStrong),
                                  labelStyle: TextStyle(
                                    fontSize: 12,
                                    fontWeight: active ? FontWeight.w700 : FontWeight.w500,
                                    color: active ? AppColors.brand : AppColors.ink,
                                  ),
                                  onSelected: (_) async {
                                    setState(() {
                                      _durationHours = hr;
                                      _selectedSlotId = null;
                                    });
                                    await _loadAvailability();
                                  },
                                );
                              }).toList(),
                            ),
                            const SizedBox(height: 10),
                            Container(
                              width: double.infinity,
                              padding: const EdgeInsets.all(10),
                              decoration: BoxDecoration(
                                color: AppColors.fill,
                                borderRadius: BorderRadius.circular(8),
                              ),
                              child: Text(
                                'Window: ${DateFormat('HH:mm').format(_arrivalTime)} - ${DateFormat('HH:mm').format(endTime)} WIB · +$_bufferMinutes min buffer until ${DateFormat('HH:mm').format(bufferEnd)} WIB',
                                style: const TextStyle(fontSize: 12, color: AppColors.ink2),
                              ),
                            ),
                          ],
                        ),
                      ),
                      const SizedBox(height: 14),

                      // 3. Real-time 2x6 Parking Map (StreamBuilder)
                      _sectionCard(
                        title: '3. Choose Slot (Live Map)',
                        trailing: TextButton.icon(
                          onPressed: _pickNearestSlot,
                          icon: const Icon(Icons.near_me_rounded, size: 16),
                          label: const Text('Nearest Slot', style: TextStyle(fontWeight: FontWeight.w700)),
                          style: TextButton.styleFrom(
                            foregroundColor: AppColors.brand,
                            padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
                            minimumSize: Size.zero,
                          ),
                        ),
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            // Zone tabs
                            if (_zones.isNotEmpty)
                              SingleChildScrollView(
                                scrollDirection: Axis.horizontal,
                                child: Row(
                                  children: _zones.map((z) {
                                    final active = z.idZona == _selectedZoneId;
                                    final areaName = _areas
                                        .where((a) => a.idArea == z.idArea)
                                        .map((a) => a.namaArea)
                                        .firstOrNull;
                                    return Padding(
                                      padding: const EdgeInsets.only(right: 8),
                                      child: ChoiceChip(
                                        label: Text(areaName != null ? '${z.namaZona} ($areaName)' : z.namaZona),
                                        selected: active,
                                        selectedColor: AppColors.brandSoft,
                                        side: BorderSide(color: active ? AppColors.brand : AppColors.lineStrong),
                                        labelStyle: TextStyle(
                                          fontSize: 12,
                                          fontWeight: active ? FontWeight.w700 : FontWeight.w500,
                                          color: active ? AppColors.brand : AppColors.ink,
                                        ),
                                        onSelected: (_) => setState(() => _selectedZoneId = z.idZona),
                                      ),
                                    );
                                  }).toList(),
                                ),
                              ),
                            const SizedBox(height: 12),

                            // Official 3-color legend (no overstay label for Member privacy)
                            Row(
                              children: [
                                _legendDot(AppColors.green, 'Available'),
                                const SizedBox(width: 14),
                                _legendDot(AppColors.orange, 'Booked'),
                                const SizedBox(width: 14),
                                _legendDot(AppColors.red, 'Occupied'),
                              ],
                            ),
                            const SizedBox(height: 12),

                            // Real-time Firebase StreamBuilder merged with schedule conflicts
                            StreamBuilder<Map<String, ParkingSlot>>(
                              stream: _slotStream,
                              builder: (context, snapshot) {
                                final liveMap = snapshot.data ?? {};
                                final merged = <ParkingSlot>[];
                                final source = _scheduleSlots.isNotEmpty ? _scheduleSlots : liveMap;

                                for (final slot in source.values) {
                                  if (_selectedZoneId != null && slot.idZona != _selectedZoneId) {
                                    continue;
                                  }
                                  final live = liveMap[slot.idSlot];
                                  var status = live?.statusLampu ?? slot.statusLampu;
                                  // Respect schedule conflict orange from time-first API
                                  if (slot.statusLampu == 'oranye' && status == 'hijau') {
                                    status = 'oranye';
                                  }
                                  merged.add(slot.copyWith(statusLampu: status));
                                }
                                merged.sort((a, b) => a.posisiGrid.compareTo(b.posisiGrid));

                                if (merged.isEmpty) {
                                  return const Padding(
                                    padding: EdgeInsets.symmetric(vertical: 20),
                                    child: Center(
                                      child: Text('No slots in this zone.', style: TextStyle(color: AppColors.ink2)),
                                    ),
                                  );
                                }

                                final topRow = merged.take(6).toList();
                                final bottomRow = merged.skip(6).take(6).toList();

                                return Column(
                                  children: [
                                    _buildSlotRow(topRow),
                                    const SizedBox(height: 10),
                                    Container(
                                      width: double.infinity,
                                      padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 6),
                                      decoration: BoxDecoration(
                                        color: AppColors.fill,
                                        borderRadius: BorderRadius.circular(6),
                                      ),
                                      child: Row(
                                        mainAxisAlignment: MainAxisAlignment.spaceBetween,
                                        children: [
                                          Container(
                                            padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 2),
                                            decoration: BoxDecoration(
                                              color: AppColors.brandSoft,
                                              borderRadius: BorderRadius.circular(4),
                                            ),
                                            child: const Text(
                                              'Gate / Lobby →',
                                              style: TextStyle(
                                                fontSize: 10,
                                                fontWeight: FontWeight.w700,
                                                color: AppColors.brand,
                                              ),
                                            ),
                                          ),
                                          const Text(
                                            'Driving lane',
                                            style: TextStyle(fontSize: 11, color: AppColors.inkMuted),
                                          ),
                                          const SizedBox(width: 24),
                                        ],
                                      ),
                                    ),
                                    const SizedBox(height: 10),
                                    if (bottomRow.isNotEmpty) _buildSlotRow(bottomRow),
                                  ],
                                );
                              },
                            ),
                          ],
                        ),
                      ),
                    ],
                  ),
                ),

                // Sticky bottom checkout summary bar
                Container(
                  padding: const EdgeInsets.fromLTRB(16, 12, 16, 16),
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
                                _selectedSlotId != null ? 'Slot $_selectedSlotId · Booking Fee (1st hr)' : 'Select a green slot',
                                style: const TextStyle(fontSize: 12, color: AppColors.ink2),
                              ),
                              const SizedBox(height: 2),
                              Text(
                                Formatters.rupiah(_bookingFee),
                                style: AppTheme.mono(fontSize: 18, color: AppColors.ink),
                              ),
                            ],
                          ),
                        ),
                        const SizedBox(width: 12),
                        SizedBox(
                          width: 170,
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

  Widget _buildSlotRow(List<ParkingSlot> rowSlots) {
    return GridView.builder(
      shrinkWrap: true,
      physics: const NeverScrollableScrollPhysics(),
      gridDelegate: const SliverGridDelegateWithFixedCrossAxisCount(
        crossAxisCount: 3,
        crossAxisSpacing: 8,
        mainAxisSpacing: 8,
        childAspectRatio: 1.55,
      ),
      itemCount: rowSlots.length,
      itemBuilder: (context, index) {
        final slot = rowSlots[index];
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
          child: AnimatedScale(
            scale: isSelected ? 1.03 : 1.0,
            duration: const Duration(milliseconds: 140),
            curve: Curves.easeOutCubic,
            child: AnimatedContainer(
              duration: const Duration(milliseconds: 160),
              curve: Curves.easeOut,
              padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 6),
              decoration: BoxDecoration(
                color: bg,
                borderRadius: BorderRadius.circular(8),
                border: Border.all(color: border, width: isSelected ? 2 : 1.2),
              ),
              child: Column(
                mainAxisAlignment: MainAxisAlignment.center,
                children: [
                  Text(
                    slot.kodeSlot,
                    style: AppTheme.mono(
                      fontSize: 14,
                      color: isSelected ? Colors.white : AppColors.ink,
                    ),
                  ),
                  const SizedBox(height: 2),
                  Text(
                    label,
                    style: TextStyle(fontSize: 10, fontWeight: FontWeight.w600, color: text),
                  ),
                ],
              ),
            ),
          ),
        );
      },
    );
  }

  Widget _sectionCard({required String title, Widget? trailing, required Widget child}) {
    return Container(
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
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              Text(title, style: const TextStyle(fontSize: 14, fontWeight: FontWeight.w700, color: AppColors.ink)),
              ?trailing,
            ],
          ),
          const SizedBox(height: 12),
          child,
        ],
      ),
    );
  }

  Widget _legendDot(Color color, String label) {
    return Row(
      mainAxisSize: MainAxisSize.min,
      children: [
        Container(width: 9, height: 9, decoration: BoxDecoration(color: color, shape: BoxShape.circle)),
        const SizedBox(width: 5),
        Text(label, style: const TextStyle(fontSize: 11, color: AppColors.ink2)),
      ],
    );
  }
}
