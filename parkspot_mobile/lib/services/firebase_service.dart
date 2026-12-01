import 'package:firebase_database/firebase_database.dart';
import '../models/parkspot_models.dart';

/// Stream real-time langsung ke Firebase RTDB (skema 12 entitas baru).
/// Digunakan bersama StreamBuilder agar perubahan warna slot & status tiket dari Web POS
/// langsung tampil instan (<1 detik) di HP Flutter tanpa perlu refresh manual.
class FlutterFirebaseService {
  final FirebaseDatabase _db = FirebaseDatabase.instance;

  /// Stream status lampu seluruh slot pada 1 cabang mall (master_slot_parkir/{idLokasi}).
  Stream<Map<String, ParkingSlot>> streamLocationSlots(String idLokasi) {
    return _db.ref('master_slot_parkir/$idLokasi').onValue.map((event) {
      final map = <String, ParkingSlot>{};
      final raw = event.snapshot.value;
      if (raw is Map) {
        raw.forEach((key, val) {
          if (val is Map) {
            final slot = ParkingSlot.fromJson(
              Map<String, dynamic>.from(val),
              key.toString(),
            );
            if (slot.statusAktif) {
              map[slot.idSlot] = slot;
            }
          }
        });
      }
      return map;
    });
  }

  /// Stream real-time 1 transaksi tiket aktif (trx_parkir/{idLokasi}/{idParkir}).
  /// Otomatis menangkap perubahan: booked -> parkir (Gate In), relokasi overstay, lunas QRIS, dan selesai (Gate Out).
  Stream<Map<String, dynamic>?> streamTicket(String idLokasi, String idParkir) {
    return _db.ref('trx_parkir/$idLokasi/$idParkir').onValue.map((event) {
      final raw = event.snapshot.value;
      if (raw is Map) {
        return Map<String, dynamic>.from(raw);
      }
      return null;
    });
  }
}
