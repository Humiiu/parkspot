class MemberUser {
  final String idUser;
  final String namaLengkap;
  final String email;
  final String username;
  final String role;
  final String assignedIdLokasi;
  final String kartuUidNfc;

  const MemberUser({
    required this.idUser,
    required this.namaLengkap,
    required this.email,
    required this.username,
    required this.role,
    this.assignedIdLokasi = '',
    this.kartuUidNfc = '',
  });

  bool get isStaff => role == 'petugas';

  factory MemberUser.fromJson(Map<String, dynamic> json) {
    return MemberUser(
      idUser: (json['id_user'] ?? '').toString(),
      namaLengkap: (json['nama_lengkap'] ?? 'Member').toString(),
      email: (json['email'] ?? '').toString(),
      username: (json['username'] ?? '').toString(),
      role: (json['role'] ?? 'member').toString(),
      assignedIdLokasi: (json['assigned_id_lokasi'] ?? '').toString(),
      kartuUidNfc: (json['kartu_uid_nfc'] ?? '').toString(),
    );
  }

  Map<String, dynamic> toJson() => {
        'id_user': idUser,
        'nama_lengkap': namaLengkap,
        'email': email,
        'username': username,
        'role': role,
        'assigned_id_lokasi': assignedIdLokasi,
        'kartu_uid_nfc': kartuUidNfc,
      };
}

class MallLocation {
  final String idLokasi;
  final String namaLokasi;
  final String alamat;
  final int bufferBookingMenit;
  final int slotKosong;
  final int totalSlot;
  final int tarifMobil;
  final int tarifBookingMobil;
  final int tarifMotor;
  final int tarifBookingMotor;

  const MallLocation({
    required this.idLokasi,
    required this.namaLokasi,
    required this.alamat,
    required this.bufferBookingMenit,
    required this.slotKosong,
    required this.totalSlot,
    required this.tarifMobil,
    required this.tarifBookingMobil,
    required this.tarifMotor,
    required this.tarifBookingMotor,
  });

  factory MallLocation.fromJson(Map<String, dynamic> json) {
    return MallLocation(
      idLokasi: (json['id_lokasi'] ?? '').toString(),
      namaLokasi: (json['nama_lokasi'] ?? '').toString(),
      alamat: (json['alamat'] ?? '').toString(),
      bufferBookingMenit: _asInt(json['buffer_booking_menit'], 30),
      slotKosong: _asInt(json['slot_kosong'], 0),
      totalSlot: _asInt(json['total_slot'], 36),
      tarifMobil: _asInt(json['tarif_mobil'], 5000),
      tarifBookingMobil: _asInt(json['tarif_booking_mobil'], _asInt(json['tarif_mobil'], 5000)),
      tarifMotor: _asInt(json['tarif_motor'], 2000),
      tarifBookingMotor: _asInt(json['tarif_booking_motor'], _asInt(json['tarif_motor'], 2000)),
    );
  }
}

class ParkingArea {
  final String idArea;
  final String namaArea;

  const ParkingArea({required this.idArea, required this.namaArea});

  factory ParkingArea.fromJson(Map<String, dynamic> json) => ParkingArea(
        idArea: (json['id_area'] ?? '').toString(),
        namaArea: (json['nama_area'] ?? '').toString(),
      );
}

class ParkingZone {
  final String idZona;
  final String idArea;
  final String namaZona;
  final int prioritasJarakLobby;
  final int maksSlot;

  const ParkingZone({
    required this.idZona,
    required this.idArea,
    required this.namaZona,
    required this.prioritasJarakLobby,
    required this.maksSlot,
  });

  factory ParkingZone.fromJson(Map<String, dynamic> json) => ParkingZone(
        idZona: (json['id_zona'] ?? '').toString(),
        idArea: (json['id_area'] ?? '').toString(),
        namaZona: (json['nama_zona'] ?? '').toString(),
        prioritasJarakLobby: _asInt(json['prioritas_jarak_lobby'], 1),
        maksSlot: _asInt(json['maks_slot'], 12),
      );
}

class ParkingSlot {
  final String idSlot;
  final String idZona;
  final String kodeSlot;
  final int posisiGrid;
  final int urutanJarak;
  final String statusLampu; // hijau | oranye | merah
  final bool statusAktif;

  const ParkingSlot({
    required this.idSlot,
    required this.idZona,
    required this.kodeSlot,
    required this.posisiGrid,
    required this.urutanJarak,
    required this.statusLampu,
    this.statusAktif = true,
  });

  bool get isAvailable => statusLampu == 'hijau';
  bool get isBooked => statusLampu == 'oranye';
  bool get isOccupied => statusLampu == 'merah';

  ParkingSlot copyWith({String? statusLampu}) => ParkingSlot(
        idSlot: idSlot,
        idZona: idZona,
        kodeSlot: kodeSlot,
        posisiGrid: posisiGrid,
        urutanJarak: urutanJarak,
        statusLampu: statusLampu ?? this.statusLampu,
        statusAktif: statusAktif,
      );

  factory ParkingSlot.fromJson(Map<String, dynamic> json, [String? key]) =>
      ParkingSlot(
        idSlot: (json['id_slot'] ?? key ?? '').toString(),
        idZona: (json['id_zona'] ?? '').toString(),
        kodeSlot: (json['kode_slot'] ?? json['id_slot'] ?? key ?? '').toString(),
        posisiGrid: _asInt(json['posisi_grid'], 1),
        urutanJarak: _asInt(json['urutan_jarak'], 1),
        statusLampu: (json['status_lampu'] ?? 'hijau').toString(),
        statusAktif: json['status_aktif'] != false,
      );
}

class LinkedMember {
  final String idUser;
  final String namaLengkap;
  final String peranAkses;

  const LinkedMember({
    required this.idUser,
    required this.namaLengkap,
    required this.peranAkses,
  });

  factory LinkedMember.fromJson(Map<String, dynamic> json) => LinkedMember(
        idUser: (json['id_user'] ?? '').toString(),
        namaLengkap: (json['nama_lengkap'] ?? '').toString(),
        peranAkses: (json['peran_akses'] ?? 'family').toString(),
      );
}

class VehicleItem {
  final String platNomorClean;
  final String platFormatted;
  final String jenisKendaraan; // mobil | motor
  final String warna;
  final String kodeKeluarga;
  final String peranAkses; // owner | family
  final int linkedCount;
  final List<LinkedMember> linkedMembers;

  const VehicleItem({
    required this.platNomorClean,
    required this.platFormatted,
    required this.jenisKendaraan,
    required this.warna,
    required this.kodeKeluarga,
    required this.peranAkses,
    required this.linkedCount,
    required this.linkedMembers,
  });

  bool get isOwner => peranAkses == 'owner';
  String get typeLabel => jenisKendaraan == 'motor' ? 'Motorcycle' : 'Car';

  factory VehicleItem.fromJson(Map<String, dynamic> json) {
    final rawMembers = json['linked_members'];
    final members = <LinkedMember>[];
    if (rawMembers is List) {
      for (final m in rawMembers) {
        if (m is Map) {
          members.add(LinkedMember.fromJson(Map<String, dynamic>.from(m)));
        }
      }
    }
    return VehicleItem(
      platNomorClean: (json['plat_nomor_clean'] ?? '').toString(),
      platFormatted: (json['plat_formatted'] ?? json['plat_nomor_clean'] ?? '').toString(),
      jenisKendaraan: (json['jenis_kendaraan'] ?? 'mobil').toString(),
      warna: (json['warna'] ?? '').toString(),
      kodeKeluarga: (json['kode_keluarga'] ?? '').toString(),
      peranAkses: (json['peran_akses'] ?? 'family').toString(),
      linkedCount: _asInt(json['linked_count'], members.length),
      linkedMembers: members,
    );
  }
}

class BillSummary {
  final int durasiJam;
  final int tarifPerJam;
  final int biayaDasar;
  final int dendaOverstay;
  final int biayaTotal;
  final int nominalBayarQris;
  final int sisaTagihan;
  final bool isOverstay;

  const BillSummary({
    required this.durasiJam,
    required this.tarifPerJam,
    required this.biayaDasar,
    required this.dendaOverstay,
    required this.biayaTotal,
    required this.nominalBayarQris,
    required this.sisaTagihan,
    required this.isOverstay,
  });

  factory BillSummary.fromJson(Map<String, dynamic> json) => BillSummary(
        durasiJam: _asInt(json['durasi_jam'], 1),
        tarifPerJam: _asInt(json['tarif_per_jam'], 5000),
        biayaDasar: _asInt(json['biaya_dasar'], 0),
        dendaOverstay: _asInt(json['denda_overstay'], 0),
        biayaTotal: _asInt(json['biaya_total'], 0),
        nominalBayarQris: _asInt(json['nominal_bayar_qris'], 0),
        sisaTagihan: _asInt(json['sisa_tagihan'], 0),
        isOverstay: json['is_overstay'] == true,
      );
}

class ActiveTicket {
  final String idParkir;
  final String idLokasi;
  final String namaLokasi;
  final String idSlot;
  final String kodeSlot;
  final String namaZona;
  final String platNomorClean;
  final String platFormatted;
  final String jenisKendaraan;
  final String statusParkir; // menunggu_bayar | booked | parkir | selesai | batal
  final String statusBayar; // belum_bayar | lunas_qris | lunas_tunai
  final String metodeBayar;
  final String alasanBatal;
  final String paymentExpiresAt;
  final int? paymentRemainingSeconds;
  final String waktuBookingMulai;
  final String waktuBookingSelesai;
  final String bufferSelesai;
  final String waktuMasuk;
  final String waktuKeluar;
  final String relocatedFrom;
  final int durasiJam;
  final int biayaTotal;
  final int nominalBayarQris;
  final int bufferBookingMenit;
  final BillSummary? bill;

  const ActiveTicket({
    required this.idParkir,
    required this.idLokasi,
    required this.namaLokasi,
    required this.idSlot,
    required this.kodeSlot,
    required this.namaZona,
    required this.platNomorClean,
    required this.platFormatted,
    required this.jenisKendaraan,
    required this.statusParkir,
    required this.statusBayar,
    this.metodeBayar = '',
    this.alasanBatal = '',
    this.paymentExpiresAt = '',
    this.paymentRemainingSeconds,
    required this.waktuBookingMulai,
    required this.waktuBookingSelesai,
    required this.bufferSelesai,
    required this.waktuMasuk,
    required this.waktuKeluar,
    required this.relocatedFrom,
    this.durasiJam = 0,
    required this.biayaTotal,
    required this.nominalBayarQris,
    required this.bufferBookingMenit,
    this.bill,
  });

  bool get isPendingPayment => statusParkir == 'menunggu_bayar';
  bool get isBooked => statusParkir == 'booked';
  bool get isBookingFlow => isPendingPayment || isBooked;
  bool get isParked => statusParkir == 'parkir';
  bool get isRelocated => relocatedFrom.isNotEmpty;
  int get remainingDue => bill?.sisaTagihan ?? (biayaTotal - nominalBayarQris).clamp(0, 1 << 30);

  factory ActiveTicket.fromJson(Map<String, dynamic> json) {
    final billJson = json['bill'];
    return ActiveTicket(
      idParkir: (json['id_parkir'] ?? '').toString(),
      idLokasi: (json['id_lokasi'] ?? '').toString(),
      namaLokasi: (json['nama_lokasi'] ?? json['id_lokasi'] ?? '').toString(),
      idSlot: (json['id_slot'] ?? '').toString(),
      kodeSlot: (json['kode_slot'] ?? json['id_slot'] ?? '').toString(),
      namaZona: (json['nama_zona'] ?? '').toString(),
      platNomorClean: (json['plat_nomor_clean'] ?? '').toString(),
      platFormatted: (json['plat_formatted'] ?? json['plat_nomor_clean'] ?? '').toString(),
      jenisKendaraan: (json['jenis_kendaraan'] ?? 'mobil').toString(),
      statusParkir: (json['status_parkir'] ?? '').toString(),
      statusBayar: (json['status_bayar'] ?? 'belum_bayar').toString(),
      metodeBayar: (json['metode_bayar'] ?? '').toString(),
      alasanBatal: (json['alasan_batal'] ?? '').toString(),
      paymentExpiresAt: (json['payment_expires_at'] ?? '').toString(),
      paymentRemainingSeconds: json['payment_remaining_seconds'] is num
          ? (json['payment_remaining_seconds'] as num).toInt()
          : null,
      waktuBookingMulai: (json['waktu_booking_mulai'] ?? '').toString(),
      waktuBookingSelesai: (json['waktu_booking_selesai'] ?? '').toString(),
      bufferSelesai: (json['buffer_selesai'] ?? '').toString(),
      waktuMasuk: (json['waktu_masuk'] ?? '').toString(),
      waktuKeluar: (json['waktu_keluar'] ?? '').toString(),
      relocatedFrom: (json['relocated_from'] ?? '').toString(),
      durasiJam: _asInt(json['durasi_jam'], 0),
      biayaTotal: _asInt(json['biaya_total'], 0),
      nominalBayarQris: _asInt(json['nominal_bayar_qris'], 0),
      bufferBookingMenit: _asInt(json['buffer_booking_menit'], 30),
      bill: billJson is Map
          ? BillSummary.fromJson(Map<String, dynamic>.from(billJson))
          : null,
    );
  }
}

class QrisChargeData {
  final String orderId;
  final int grossAmount;
  final String qrString;
  final String? qrUrl;
  final String expiryTime;
  final bool midtransLive;
  final bool allowSandboxFallback;

  const QrisChargeData({
    required this.orderId,
    required this.grossAmount,
    required this.qrString,
    this.qrUrl,
    required this.expiryTime,
    required this.midtransLive,
    this.allowSandboxFallback = false,
  });

  factory QrisChargeData.fromJson(
    Map<String, dynamic> json,
    bool live, {
    bool allowSandboxFallback = false,
  }) =>
      QrisChargeData(
        orderId: (json['order_id'] ?? '').toString(),
        grossAmount: _asInt(json['gross_amount'], 0),
        qrString: (json['qr_string'] ?? '').toString(),
        qrUrl: json['qr_url']?.toString(),
        expiryTime: (json['expiry_time'] ?? '').toString(),
        midtransLive: live,
        allowSandboxFallback: allowSandboxFallback,
      );
}

int _asInt(dynamic value, int fallback) {
  if (value is int) return value;
  if (value is double) return value.round();
  if (value is String) return int.tryParse(value) ?? fallback;
  return fallback;
}
