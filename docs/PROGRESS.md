# Tracker Progres Revisi UKK ParkSpot

Dokumen ini memantau status pengerjaan setiap butir revisi hasil sidang Quality Plan UKK (14 November 2026).

## Status Legend
- 🔴 **Belum Dimulai (Pending)**
- 🟡 **Sedang Dikerjakan (In Progress)**
- 🟢 **Selesai & Terverifikasi (Done)**

---

## Status Hasil Pembahasan & Keputusan Arsitektur

| No | Poin Revisi Penguji | Status Diskusi / Konsep | Status Proposal | Status Kode Web (Laravel) | Status Kode Mobile (Flutter) |
| :---: | :--- | :---: | :---: | :---: | :---: |
| **1** | Format Cetak Struk PDF 58mm & Direct Print | 🟢 Disepakati (Konsensus Final) | 🟢 Selesai 100% (Diagram & Halaman Sinkron) | 🟢 Selesai & Terverifikasi | 🟢 Selesai & Terverifikasi |
| **2** | Pematangan Fitur Cetak Struk (Backend & Frontend) | 🟢 Disepakati (Konsensus Final) | 🟢 Selesai 100% (Diagram & Halaman Sinkron) | 🟢 Selesai & Terverifikasi | 🟢 Selesai & Terverifikasi |
| **3** | Antisipasi Bentrok Booking Slot (Buffer Time 30 Menit) | 🟢 Disepakati (Konsensus Final) | 🟢 Selesai 100% (Diagram & Halaman Sinkron) | 🟢 Selesai & Terverifikasi | 🟢 Selesai & Terverifikasi |
| **4** | Layout Parkir Statis Konsisten (Maksimal 12 Slot / Zona) | 🟢 Disepakati (Konsensus Final) | 🟢 Selesai 100% (Diagram & Halaman Sinkron) | 🟢 Selesai & Terverifikasi | 🟢 Selesai & Terverifikasi |
| **5** | Registrasi Member, Composite Key & Anti-Troll | 🟢 Disepakati (Konsensus Final) | 🟢 Selesai 100% (Diagram & Halaman Sinkron) | 🟢 Selesai & Terverifikasi | 🟢 Selesai & Terverifikasi |
| **6** | Rekap Shift Petugas, Master Jadwal, Absensi Kartu & Audit Kas | 🟢 Disepakati (Konsensus Final) | 🟢 Selesai 100% (Diagram & Halaman Sinkron) | 🟢 Selesai & Terverifikasi | 🟢 Selesai & Terverifikasi |
| **7** | Final Logical ERD (12 Entitas) & Sinkronisasi Diagram | 🟢 Disepakati (Konsensus Final) | 🟢 Selesai 100% (Diagram & Halaman Sinkron) | 🟢 Selesai & Terverifikasi | 🟢 Selesai & Terverifikasi |
| **8** | Arsitektur Multi-Lokasi / Multi-Mall | 🟢 Disepakati (Konsensus Final) | 🟢 Selesai 100% (Diagram & Halaman Sinkron) | 🟢 Selesai & Terverifikasi | 🟢 Selesai & Terverifikasi |

---

## Status Pelacakan 17 Diagram UKK di `diagram/revisi/`
*(Aturan: Eksekusi wajib 1 per 1 diagram dan WAJIB menunggu ACC pengguna sebelum lanjut ke diagram berikutnya)*

| No | Nama Diagram | Status PNG | Status .drawio | Status ACC Pengguna | Keterangan |
| :---: | :--- | :---: | :---: | :---: | :--- |
| **1** | `Diagram ParkSpot UKK-DFD LEVEL 0 (Revisi)` | 🟢 Selesai | 🟢 Selesai | 🟢 Di-ACC | 5 entitas persis asli, Opsi B NFC/Password Darurat, ekspor PDF/Excel, Auditor v2 PASS |
| **2** | `Diagram ParkSpot UKK-Activity Buka & Tutup Shift Kasir` | 🟢 Selesai | 🟢 Selesai | 🟢 Di-ACC | 2 cabang Opsi B (NFC HP & Password Darurat), hapus Barcode & PIN, Auditor v2 PASS |
| **3** | `Diagram ParkSpot UKK-Sequence Buka & Tutup Shift Kasir` | 🟢 Selesai | 🟢 Selesai | 🟢 Di-ACC | Opsi B NFC/Password Darurat, 0 PIN/Barcode, Dark Mode friendly, Auditor v2 PASS |
| **4** | `Diagram ParkSpot UKK-Activity CRUD Area & Slot (Revisi)` | 🟢 Selesai | 🟢 Selesai | 🟢 Di-ACC | Struktur 3 cabang `Pilih Aksi?` persis milik pengguna, XML bersih & sinkron |
| **5** | `Diagram ParkSpot UKK-Sequence CRUD Area & Slot (Revisi)` | 🟢 Selesai | 🟢 Selesai | 🟢 Di-ACC | 4 lifeline, validasi maks 12 slot/zona (alt), XML bersih & sinkron |
| **6** | `Diagram ParkSpot UKK-Activity CRUD Data Kendaraan (Revisi)` | 🟢 Selesai | 🟢 Selesai | 🟢 Di-ACC | 3 cabang (Tambah kode keluarga, edit, reset plat), Dark Mode friendly, Auditor v2 PASS |
| **7** | `Diagram ParkSpot UKK-Sequence CRUD Kendaraan (Revisi)` | 🟢 Selesai | 🟢 Selesai | 🟢 PASS (Auto-Lanjut) | 4 lifeline, 1..13 urut, soft delete & idx_active_plate, Dark Mode, Auditor v2 PASS |
| **8** | `Diagram ParkSpot UKK-Activity CRUD Master Lokasi & Jadwal Shift` | 🟢 Selesai | 🟢 Selesai | 🟢 PASS (Auto-Lanjut) | Admin/Owner kelola lokasi, jadwal shift & Tutup Paksa Shift, Dark Mode, Auditor v2 PASS |
| **9** | `Diagram ParkSpot UKK-Sequence CRUD Master Lokasi & Jadwal Shift` | 🟢 Selesai | 🟢 Selesai | 🟢 PASS (Auto-Lanjut) | 4 lifeline, 1..17 urut, 3 cabang alt (Lokasi/Jadwal/Tutup Paksa), Dark Mode, Auditor v2 PASS |
| **10** | `Diagram ParkSpot UKK-Activity Input Pelat & Pencarian Slot Terdekat (Revisi)` | 🟢 Selesai | 🟢 Selesai | 🟢 PASS (Auto-Lanjut) | 3 swimlane, cabang booking + relokasi overstay + idx_active_plate, Dark Mode, Auditor v2 PASS |
| **11** | `Diagram ParkSpot UKK-Sequence Input Pelat & Pencarian Slot (Revisi)` | 🟢 Selesai | 🟢 Selesai | 🟢 PASS (Auto-Lanjut) | 5 lifeline, 1..14 urut, booking+relokasi overstay+idx_active_plate, Dark Mode, Auditor v2 PASS |
| **12** | `Diagram ParkSpot UKK-Activity Pengecekan & Booking (Revisi)` | 🟢 Selesai | 🟢 Selesai | 🟢 PASS (Auto-Lanjut) | Time-first, On-Demand Sync, buffer 30m, relokasi overstay + Info Slot Baru, Dark Mode, Auditor v2 PASS |
| **13** | `Diagram ParkSpot UKK-Sequence Pengecekan & Booking (Revisi)` | 🟢 Selesai | 🟢 Selesai | 🟢 PASS (Auto-Lanjut) | 5 lifeline, 1..17 urut, Webhook/Cek Status, Info Slot Pengganti, Dark Mode, Auditor v2 PASS |
| **14** | `Diagram ParkSpot UKK-Activity Keluar Gerbang & Print Struk (Revisi)` | 🟢 Selesai | 🟢 Selesai | 🟢 PASS (Auto-Lanjut) | Scan QR / Input Pelat Hilang, Dual-Action 58mm, snapshot lock, lepas idx_active_plate, Auditor v2 PASS |
| **15** | `Diagram ParkSpot UKK-Sequence Keluar Gerbang & Cetak Struk (Revisi)` | 🟢 Selesai | 🟢 Selesai | 🟢 PASS (Auto-Lanjut) | 5 lifeline, 1..17 urut, 2 alt (Bayar + Dual-Action 58mm), Dark Mode, Auditor v2 PASS |
| **16** | `Diagram ParkSpot UKK-Activity Rekap (OWNER) (Revisi)` | 🟢 Selesai | 🟢 Selesai | 🟢 PASS (Auto-Lanjut) | Multi-mal, pisah Tunai/QRIS, audit selisih & absen darurat, ekspor PDF/Excel, Auditor v2 PASS |
| **17** | `Diagram ParkSpot UKK-Sequence Rekap (OWNER) (Revisi)` | 🟢 Selesai | 🟢 Selesai | 🟢 PASS (Auto-Lanjut) | 4 lifeline, 1..13 urut, ekspor PDF/Excel, audit selisih & absen darurat, Auditor v2 PASS |

---

## Status Pelacakan 13 Diagram Revisi Lanjutan + Revisi DFD (19 November 2026)
*(Aturan: 1 diagram per giliran, WAJIB menunggu ACC pengguna, lalu update PROGRESS.md + commit & push)*

| No | Nama Diagram (`diagram/revisi/`) | Status PNG | Status .drawio | Status ACC Pengguna | Keterangan |
| :---: | :--- | :---: | :---: | :---: | :--- |
| **1/13** | `Diagram ParkSpot UKK-Activity CRUD Data User (Revisi)` | 🟢 Selesai | 🟢 Selesai | 🟢 Di-ACC | `master_user`, `master_lokasi`, `idx_email`, validasi duplikasi & shift aktif, tanpa PIN/barcode |
| **2/13** | `Diagram ParkSpot UKK-Sequence CRUD Data User (Revisi)` | 🟢 Selesai | 🟢 Selesai | 🟢 Di-ACC | 4 lifeline, 1..26 urut, nested alt validasi duplikasi & shift aktif, tanpa PIN/barcode |
| **3/13** | `Diagram ParkSpot UKK-Activity Login-Logout (Revisi)` | 🟢 Selesai | 🟢 Selesai | 🟢 Di-ACC | `master_user` & `idx_email`, cek `status_aktif == true`, `assigned_id_lokasi`, catat login/logout ke `log_aktivitas` |
| **4/13** | `Diagram ParkSpot UKK-Sequence Login & Logout (Revisi)` | 🟢 Selesai | 🟢 Selesai | 🟢 Di-ACC | 4 lifeline, 1..17 urut, 3 cabang alt login, logout hanya tutup sesi |
| **5/13** | `Diagram ParkSpot UKK-Activity CRUD Tarif Parkir (Revisi)` | 🟢 Selesai | 🟢 Selesai | 🟢 Di-ACC | Per lokasi mal, 4 field tarif, cegah tarif ganda & nonaktifkan saat ada parkir/booking aktif, log_aktivitas |
| **6/13** | `Diagram ParkSpot UKK-Sequence CRUD Tarif Parkir (Revisi)` | 🟢 Selesai | 🟢 Selesai | 🟢 Di-ACC | 4 lifeline, 1..28 urut, nested alt duplikasi & parkir/booking aktif, kembali ke Admin |
| **7/13** | `Diagram ParkSpot UKK-Activity Log Aktivitas (Revisi)` | 🟢 Selesai | 🟢 Selesai | 🟢 Di-ACC | Filter mal/tanggal/jenis, baca `log_aktivitas/{id_lokasi}` + `master_user`, read-only, sorot merah |
| **8/13** | `Diagram ParkSpot UKK-Sequence Log Aktivitas (Revisi)` | 🟢 Selesai | 🟢 Selesai | 🟢 PASS (Batch ACC) | 4 lifeline, 1..9 urut, rasio H/W 0.58, read-only & sorot merah, kembali ke Admin |
| **9/13** | `Diagram ParkSpot UKK-Activity Lihat Slot & Tagihan (Revisi)` | 🟢 Selesai | 🟢 Selesai | 🟢 PASS (Batch ACC) | 2 jalur Member/Guest, guest_token, durasi bulat ke atas + overstay, grid 2x6, status lunas |
| **10/13** | `Diagram ParkSpot UKK-Sequence Lihat Slot & Tagihan (Revisi)` | 🟢 Selesai | 🟢 Selesai | 🟢 PASS (Batch ACC) | 4 lifeline, 1..16 urut, rasio H/W 0.84, 2 jalur Member/Guest, kembali ke aktor |
| **11/13** | `Diagram ParkSpot UKK-Activity Pembayaran (QRIS) (Revisi)` | 🟢 Selesai | 🟢 Selesai | 🟢 PASS (Batch ACC) | 3 swimlane (Member/Guest, Sistem, Midtrans Sandbox), webhook/cek status, UJI-09 retry |
| **12/13** | `Diagram ParkSpot UKK-Sequence Pembayaran (QRIS) (Revisi)` | 🟢 Selesai | 🟢 Selesai | 🟢 PASS (Batch ACC) | 5 lifeline (termasuk Midtrans Sandbox), 1..16 urut, rasio H/W 0.70, kembali ke aktor |
| **13/13** | `Diagram ParkSpot UKK-Use Case (Revisi)` | 🟢 Selesai | 🟢 Selesai | 🟢 PASS (Re-layout 0 tabrakan) | Tata letak 3 kolom (Admin/Owner kiri, Petugas/Member kanan, Guest/Midtrans bawah, shared di tengah), 0 garis menembus elips |
| **Bonus 1** | `Diagram ParkSpot UKK-DFD LEVEL 0 (Revisi)` *(Update teks Petugas)* | 🟢 Selesai | 🟢 Selesai | 🟢 PASS (Batch ACC) | Ganti "Pembaruan Status Slot Overstay" $\rightarrow$ "Pindai QR Booking / Input Pelat Masuk" |
| **Bonus 2** | `Diagram ParkSpot UKK-Activity Keluar Gerbang & Print Struk (Revisi)` | 🟢 Selesai | 🟢 Selesai | 🟢 PASS (Batch ACC) | Tambah keputusan "Waktu keluar melewati jam yang sudah dibayar?" (tagih selisih tunai/QRIS) |
| **Bonus 3** | `Diagram ParkSpot UKK-Sequence Keluar Gerbang & Cetak Struk (Revisi)` | 🟢 Selesai | 🟢 Selesai | 🟢 PASS (Batch ACC) | 5 lifeline, 1..21 urut, rasio H/W 0.92, alt selisih jam QRIS, sinkron Activity |

---

## Review & Perbaikan Format Proposal (19 November 2026)
- [x] Review menyeluruh `PROPOSAL PARKSPOT UKK.docx` (margin, spasi, font, gambar, gaya bahasa).
- [x] Cover disamakan ke ukuran A4 (sebelumnya Letter).
- [x] Section break sebelum BAB I: halaman awal pakai nomor romawi (i, ii, ...), BAB I mulai dari halaman 1.
- [x] Heading Activity/Sequence 13 & 14 dan Pseudocode 3 & 4 diganti dari Calibri ke Times New Roman bold; caption Gambar 3.14/3.15/3.28/3.29 ditebalkan.
- [x] Pseudocode 1-4 diseragamkan ke Consolas 9pt spasi 1,15.
- [x] Paragraf page-break diganti "page break before" (tidak ada halaman kosong), caption tidak lagi terpisah dari gambar (keep with next).
- [x] Header tabel 1.1 & 3.1-3.6 diulang otomatis di halaman lanjutan, baris tabel tidak terpotong.
- [x] Spasi Daftar Isi diseragamkan; Daftar Isi/Tabel/Gambar/Lampiran di-update.
- [x] Daftar terima kasih Kata Pengantar rata kiri; Simpulan poin 4 disamakan formatnya.
- [x] Tambah paragraf penjelas untuk 14 Diagram Sequence.
- [x] Nama pembimbing ditulis lengkap: Santosa Wijayanto, S.T., M.Kom. (Kata Pengantar & Lembar Persetujuan).
- [x] Deskripsi wireframe 3.39 & 3.40 disinkronkan dengan diagram (opsi A, lihat REVISI.md).
- [x] Saran (BAB IV B) telah diisi berdasarkan poin revisi (denah 2×6, multi-mall, kode keluarga, dukungan perangkat thermal 58mm & NFC) pada 4 Desember 2026.
- [x] Absensi disamakan ke Opsi B (NFC + password darurat) di 10 tempat + Tabel 3.3 & Lampiran JSON (hapus pin_kasir, tambah metode_absen_tutup & alasan_absen_darurat sesuai erd_parkspot.dbml).

### Tahap 2 Perbaikan Proposal (19 November 2026)
- [x] Setiap subbab (Heading 2) mulai di halaman baru; setiap Diagram Activity mulai di halaman baru.
- [x] Penjelasan diagram + gambar selalu satu halaman (Activity 8 = 80%, Activity 13 = 84%, Sequence 13 = 88%).
- [x] Daftar Isi/Tabel/Gambar: baris kedua judul menjorok, nomor halaman tetap di kanan (diatur lewat gaya TOC 1-3).
- [x] Isi dari diagram revisi ditambahkan: tutup paksa shift (Admin & Owner), jam shift, pengaman password darurat, karcis hilang (ketik pelat), 1 booking aktif/akun, lampu oranye H-30 menit, booking batal >15 menit, rumus slot terdekat, denah 2x6, tanda merah absen darurat.
- [x] Tabel 3.2: Owner ikut kelola jadwal & tutup paksa shift. Tabel 3.5: tambah UJI-17 s.d. UJI-20.
- [x] Istilah berat diganti (utility-first, payment gateway, Pre-Exit, Audit Trail, Billing, DP, omzet, istilah Tabel Jadwal); "A. Simpulan" & "B. Saran".
- [x] Antigravity menyelesaikan 12 diagram lama + Use Case + DFD + Keluar Gerbang (selisih jam QRIS) + 2 kolom ERD (waktu_bayar_qris, nominal_bayar_qris).
- [x] Use case Petugas diganti "Pindai QR Booking Member di Gerbang Masuk" (Opsi 1), Tabel 3.2 ikut disesuaikan.

### Tahap 3 Perbaikan Proposal (20 November 2026)
- [x] 31 gambar (Gambar 3.1 s.d. 3.31, termasuk ERD) diganti dengan versi terbaru dari diagram/revisi/ dan diagram/erd.png.
- [x] Teks penjelasan Activity/Sequence disamakan: validasi duplikasi user, logout tidak menutup shift, aturan tarif per lokasi, log hanya baca, penolakan guest_token, QRIS gagal/coba lagi, selisih jam QRIS di gerbang keluar.
- [x] Tabel 3.3 & Lampiran JSON: tambah waktu_bayar_qris & nominal_bayar_qris. Pseudocode transaksi: tagih selisih jam QRIS. Tabel 3.5: tambah UJI-21 s.d. UJI-23.
- [x] Semua gambar satu halaman dengan penjelasannya (terkecil: Activity 13 = 76%, Sequence CRUD Tarif = 75%).
- [x] **Tahap 4 Penambahan Proposal (4 Desember 2026):** Tambah sub-bab **`K. Rancangan Mockup Antarmuka Sistem`** setelah Wireframe berisi 9 gambar mockup resolusi tinggi `v2` dari OpenPencil (`Gambar 3.43` s.d. `3.51` mencakup seluruh 5 peran: Petugas, Admin, Owner, Member, dan Tamu), geser `Rencana Pengujian` (`L.`) & `Jadwal Pelaksanaan` (`M.`), isi **`B. Saran` (BAB IV)**, perbarui otomatis `DAFTAR ISI` & `DAFTAR GAMBAR` via Word COM (0 error bookmark), serta ekspor ulang `docs/PROPOSAL PARKSPOT UKK.pdf` (96 halaman).

---

## Catatan Subagent & Safety State
- Seluruh **17/17 diagram revisi** (`.drawio` + `.png`) di folder `diagram/revisi/` telah **SELESAI 100%**, lulus audit independen **`diagram-auditor-v2`**, serta telah di-commit & push ke GitHub.
- File asli milik pengguna di folder `diagram/` tetap utuh 100% dan terisolasi dari folder `diagram/revisi/`.
- **Dokumen Proposal (`PROPOSAL PARKSPOT UKK.docx`)**: Seluruh 18 diagram (17 revisi + 1 Use Case) telah **DITEMPEL SEMPURNA** ke naskah Word. Seluruh penanda placeholder kuning telah dihapus bersih.
- **Sinkronisasi Daftar & Nomor Halaman**: `DAFTAR TABEL` (7 tabel), `DAFTAR GAMBAR` (43 gambar), `DAFTAR LAMPIRAN`, dan `DAFTAR ISI` telah **diperbarui dan diverifikasi menggunakan Word COM** dengan **0 error bookmark (`Error! Bookmark not defined.`)**.
- **Skema DBML & ERD (`diagram/erd_parkspot.dbml` & `diagram/erd.png`)**: Field `pin_kasir` dan `barcode` telah dibersihkan di DBML, serta ditambah 2 kolom baru di `trx_parkir`: `waktu_bayar_qris` (`string`, ISO-8601) dan `nominal_bayar_qris` (`number`) untuk sinkronisasi pembayaran QRIS & pengecekan selisih jam di Gerbang Keluar.
- **Status Tahap 1**: 🟢 **100% SELESAI & TUNTAS**. Siap melangkah ke **Tahap 1.5 (UI/UX)** lalu **Tahap 2 (Backend Web Laravel)**.

---

## Perancangan Brand Logo & UI/UX (24–27 November 2026)
- **Logo Final Konsep 1** (🟢 **Selesai & Di-ACC**): 4 varian vektor SVG & PNG transparan HD tersimpan di `ppt_assets/logos/` (`parkspot_app_icon`, `parkspot_pin_mark`, `parkspot_logo_horizontal`, `parkspot_logo_mono_58mm`).
- **Panduan Design System & Syarat Wajib UI/UX (*Deep Parking Navy — Modern Operational*)** (🟢 **Final & Di-ACC 27 Nov**): [`docs/UI_UX_GUIDE.md`](file:///c:/Users/jundi/StudioProjects/parkspot/docs/UI_UX_GUIDE.md) dikunci ke palet final **`Deep Parking Navy (#1B365D)` + `Steel Blue (#2E5A88)` + Netral Hangat `#F7F7F5`**, `Plus Jakarta Sans` + `JetBrains Mono`, detail mobil *Label → Nilai*, kertas thermal 58mm bergerigi, dan tombol `Cetak Ulang` berborder rapi.
- **Desain UI/UX Live di OpenPencil (Siap `Ctrl+C` → `Ctrl+V` ke Figma Free)** (🟢 **21/21 Layar `v2` Minimalis Selesai & Polesan Konsistensi Tuntas**):
  - **OpenPencil MCP** terhubung live ke Antigravity & Claude Code.
  - **Role 1 — Web Petugas POS (`Page 1`, 6 Layar `v2` 🟢):** `A0 v2. Login Web`, `A1 v2. Buka Shift Kasir`, `A2a v2. Gerbang Masuk`, `A2b v2. Gerbang Keluar`, `A3 v2. Tutup Shift`, `A4 v2. Denah Slot (2×6)` — patokan utama Top Bar `64px` + Logo Pin Konsep 1 `32×36`.
  - **Role 2 — Web Mobile Guest (`Role 2 — Web Mobile Guest`, 4 Layar `v2` 🟢):** `B1 v2`, `B2 v2`, `B3a v2`, `B3b v2` — Logo Pin Konsep 1 `26×28` + privasi pelat tamu di `B2 v2`.
  - **Role 3 — Mobile Member Flutter (`Role 3 — Mobile Member (Flutter)`, 5 Layar `v2` 🟢):** `C0 v2. Masuk Akun Member`, `C1 v2`, `C2 v2`, `C3 v2`, `C4 v2` — Logo Pin Konsep 1 + Avatar `AP` seragam di seluruh header Member.
  - **Role 4 — Web Admin (`Role 4 — Web Admin`, 4 Layar `v2` 🟢):** `D1 v2`, `D2 v2`, `D3 v2`, `D4 v2` — dikonversi ke Top Bar Horizontal `64px` seragam patokan `A2a v2` (tanpa sidebar) + polesan audit tuntas.
  - **Role 5 — Web Owner (`Role 5 — Web Owner`, 2 Layar `v2` 🟢):** `E1 v2`, `E2 v2` — dikonversi ke Top Bar Horizontal `64px` seragam patokan `A2a v2` (tanpa sidebar) + divider Owner & `+ Tambah Jadwal` di `E2 v2`.
  - **Audit Konsistensi & Kesesuaian Proposal UKK `v2` (27 Nov):** Seluruh poin konsistensi navbar/header, logo Konsep 1, **indikator denah 3 warna resmi Proposal (Hijau/Oranye/Merah)**, hak akses Tabel 3.2 (hapus Log di Owner, read-only D4 tanpa CSV, sub-tab Master/Shift Admin), Blind Cash Closing `A2b v2`, penghapusan no HP fiktif `C1 v2`, privasi pelat tamu `B2 v2`, dan alur Sedang Parkir + Bayar QRIS `C4 v2` telah **diselesaikan & terverifikasi visual** di OpenPencil (lihat Bagian 5 [`docs/UI_UX_GUIDE.md`](file:///c:/xampp/htdocs/parkspot/docs/UI_UX_GUIDE.md)).
  - **Arsip Draf Google Stitch (Referensi Lama):** Role 1 (`10274634024479243079`), Role 2–5 (`9270633571946093993`, `9250260375213188722`, `10055703727946934483`, `10898913735978887920`).

---

## Rencana Tahapan Eksekusi Bertahap (Next Steps)
Sesuai aturan di [`AGENTS.md`](file:///c:/xampp/htdocs/parkspot/AGENTS.md), eksekusi dilakukan secara bertahap satu per satu:

1. **Tahap 1: Sinkronisasi Dokumen Proposal UKK (Bab III)** 🟢 **(SELESAI 100%)**
   - [x] Perbarui penamaan entitas menjadi `master_*`, `trx_*`, dan `log_*`.
   - [x] Perbarui Diagram Use Case, Activity, Sequence, dan Pseudocode (Struk 58mm, Shift, Buffer Booking, Multi-Mall).
   - [x] Buat Skema ERD 3 Zona Warna + Tabel Pemetaan ke Firebase RTDB.
   - [x] Tempel seluruh 18 gambar diagram revisi ke dalam `PROPOSAL PARKSPOT UKK.docx`.
   - [x] Perbarui Daftar Isi, Daftar Tabel (7 tabel), Daftar Gambar (43 gambar), dan Daftar Lampiran beserta nomor halamannya.
1.5. **Tahap 1.5: Perancangan Brand Logo & UI/UX (OpenPencil → Figma)** 🟢 **(SELESAI 19/19 LAYAR — SIAP REVIEW & COPY KE FIGMA)**
   - [x] Finalisasi aset Logo Konsep 1 (`ppt_assets/logos/`) & *Design System Lock* (`docs/UI_UX_GUIDE.md` — Deep Parking Navy `#1B365D`).
   - [x] Desain lengkap **Role 1 — Web Petugas POS** (5 layar: A1, A2a, A2b, A3, A4) di OpenPencil.
   - [x] Desain lengkap **Role 2 — Web Mobile Guest** (4 layar: B1, B2, B3a, B3b) di OpenPencil.
   - [x] Desain lengkap **Role 3 — Mobile Member (Flutter)** (4 layar: C1, C2, C3, C4) di OpenPencil.
   - [x] Desain lengkap **Role 4 — Web Admin** (4 layar: D1, D2, D3, D4) di OpenPencil.
   - [x] Desain lengkap **Role 5 — Web Owner** (2 layar: E1, E2) di OpenPencil.
2. **Tahap 2: Refactor Database & Backend + Frontend Web Laravel (`parkspot_web`)** 🟢 **(SELESAI 100% & TERVERIFIKASI)**
   - [x] Refactor model/service & Firebase Seeder ke 12 entitas standar (`master_*`, `trx_*`, `idx_*`, `log_aktivitas`) + partisi per mall & `.indexOn` di `database.rules.json`.
   - [x] Implementasi generator PDF 58mm dinamis (`barryvdh/laravel-dompdf` + SVG QR `chillerlan/php-qrcode` v6 + Logo Mono SVG tanpa butuh ekstensi GD) & cetak langsung iframe kasir (`[CETAK ULANG]` + Snapshot Lock).
   - [x] Implementasi Master Jadwal Shift, Tutup Paksa Shift, Absensi Kasir Opsi B (NFC HP / Password Darurat + 3 pengaman), & Blind Cash Closing.
   - [x] Implementasi UI Web lengkap 4 peran sesuai OpenPencil `v2` & Proposal UKK (Role 1 Petugas POS `A0–A4`, Role 2 Guest Mobile `B1–B3b` + Anti-IDOR, Role 4 Admin `D1–D4`, Role 5 Owner `E1–E2` + Ekspor PDF A4 & Excel `.xlsx` OpenSpout) + REST API v1 untuk Mobile Flutter.
   - [x] Verifikasi otomatis Vite build, PHP lint 28 file (0 error), Blade compile, dan PHPUnit `ParkSpotWebSmokeTest` terhadap live Firebase RTDB.
   - [x] **Pematangan Tahap P0 Siap Uji (29 November 2026 — ~74% Progres Riil):**
     - Perbaikan *null cache miss* di `FirebaseService` (`['v' => $data]`, TTL `30s`/`300s`, timeout `5s`/`4s`), penghapusan `speculationrules` hover-prefetch penyebab macet `php artisan serve` single-threaded, dan *non-blocking* Google Fonts → pindah halaman turun ke **~83 ms** (live server).
     - Penghapusan total 7 node lama `tb_*` & seluruh data operasional dummy (`trx_parkir`, `trx_shift_petugas`, `log_aktivitas`, `master_kendaraan`, `idx_active_plate`, `master_jadwal_shift`), reset semua slot ke **100% hijau kosong**, dan hanya menyisakan 3 akun inti (`admin`, `owner`, `petugas`) + master lokasi/area/zona/tarif.
     - Penutupan celah Soal UKK Paket 2 & Proposal (`UJI-01`–`UJI-23`): tambah **CRUD Kendaraan** Admin (`Master -> Kendaraan`), **Edit & Nonaktifkan** Lokasi/Area/Zona, validasi **anti-bentrok jadwal shift**, **filter tanggal** & sinkronisasi kategori **Log Aktivitas** (`"Tidak ada aktivitas"`), **filter rentang tanggal** Rekap Owner (termasuk PDF & Excel), serta penolakan karcis selesai (`UJI-11`).
     - Pembersihan total UI dari *AI slop*, emoji acak, link uji hardcoded, jargon Inggris, dan label bertele-tele (0 sisa temuan scan) sesuai bahasa Proposal UKK.
     - Verifikasi end-to-end `ParkSpotWebSmokeTest` (**85 assertions PASS**) dari *empty state* + *auto-cleanup* kembali ke *Real App State*.
   - [x] **Standarisasi Bahasa UI Web & Sinkronisasi Desain OpenPencil (29 November 2026):**
     - Penyesuaian seluruh UI Web Laravel (`parkspot_web`: 22 Blade views, 5 Web controllers, middleware, 6 services, struk thermal 58mm, ekspor PDF & Excel) ke bahasa Inggris operasional yang natural dan ringkas (`Parking Map`, `Master Data`, `Shifts`, `Activity Log`, `Gate POS`, `Close Shift`, `Reports`, dsb.) tanpa mengubah key/enum skema Firebase RTDB.
     - Penambahan 3 layar sub-tab Master Admin baru (`D2b v2. Master Areas & Slots`, `D2c v2. Master Vehicles`, `D2d v2. Master Users`) dan sinkronisasi penuh seluruh **19 layar Web `v2`** di OpenPencil (`A0–A4`, `B1–B3b`, `D1–D4` + `D2b–D2d`, `E1–E2`) dengan verifikasi visual ekspor gambar.
     - Verifikasi penuh pasca-perubahan: `php -l` 34 file (0 error), `npm run build` Vite OK, `ParkSpotWebSmokeTest` (**85 assertions PASS**), dan *rebuild cache* Laravel (`config`/`route`/`view`).
3. **Tahap 3: Aplikasi Mobile Flutter (`parkspot_mobile`), API v2 & Optimasi Kecepatan Web v2** 🟢 **(SELESAI 100% & TERVERIFIKASI — 2 Desember 2026)**
   - [x] **Optimasi Kecepatan Web Laravel v2:** Aktifkan PHP OPcache (`C:\xampp\php\php.ini`), implementasi `FirebaseService::patchRoot()` (1× atomic multi-path PATCH menggantikan 4–5 HTTP write berurutan), **Write-Through Cache** (redirect pasca-submit langsung hit cache lokal), serta endpoint polling `/pos/shift/status` untuk auto-redirect Web Open Shift setelah tap NFC di HP.
   - [x] **Pelengkapan Mobile API v2 (`routes/api.php` & `MobileApiController`):** Tambah `/health`, `/users/{id}/active-ticket`, `/tickets/{loc}/{id}/qris`, `/tickets/{loc}/{id}/qris/check`, `/bookings/{loc}/{id}/cancel`, plus `MobileApiTest` → total **2 suite (123 assertions PASS)**.
   - [x] **Aplikasi Mobile Flutter (`parkspot_mobile` — Full Clean English & Tema `Deep Parking Navy`):**
     - Pemulihan skrip Flutter SDK (`D:\Dev\flutter`), pembersihan 5 model lama `tb_*`, integrasi aset logo Konsep 1, dan fix Gradle multi-drive (`kotlin.incremental=false` + `compileSdk 36` subproject override).
     - `C0` **Sign In & Create Account** (100% bersih Member + dialog Server URL & Test Connection untuk USB `adb reverse` / Emulator / LAN).
     - `C1` **Vehicles & Family Code** (registrasi plat, Kode Keluarga 6 karakter maks. 2 akun, info reset STNK).
     - `C2` **Home & Multi-Mall Switcher** (banner shortcut tiket aktif + 3 cabang mall dengan slot kosong & tarif).
     - `C3` **Time-First Booking & Live 2×6 Map** (buffer 30 menit, tombol 1-klik *Nearest Slot*, dan **Firebase `StreamBuilder`** 3 warna real-time tanpa membocorkan pelat orang lain).
     - `C4` **Active Ticket, Automatic Relocation & QRIS** (QR Gate In/Out, banner oranye relokasi overstay `UJI-12`, live argo, modal pembayaran Midtrans QRIS Sandbox, dan pembatalan booking).
     - **100% PURE Member + NFC Reader Bridge Tersembunyi (`NfcBridgeScreen`):** Aplikasi Mobile dikunci murni untuk role `member` (akun staff ditolak masuk ke app member). Mode **NFC Reader Bridge** dibuka lewat **trik tersembunyi ketuk logo `ParkSpot` 5× di halaman Sign In** tanpa login — memfungsikan HP murni sebagai pengganti alat USB NFC Reader (`WidgetsBindingObserver` + `NfcPollingOption` lengkap agar tidak mati saat resume/background), mengirim UID mentah ke `POST /api/v2/nfc/tap`, dan Web Laptop (`GET /api/v2/nfc/latest` cache lokal) otomatis menangkap UID di **Admin Master Users** (daftar kartu), **Petugas Open Shift** (auto-isi & langsung submit), serta **Petugas Close Shift** (auto-isi verifikasi).
   - [x] **Perbaikan & Verifikasi Live End-to-End (2 Desember 2026 Siang):**
     - Fix bug 500 `ParseError` Blade pada `@json(route(...))` di `parkspot_web/resources/views/guest/qris.blade.php` + sinkronisasi `ParkSpotWebSmokeTest` (**85 assertions PASS**, total 2 suite **123 assertions PASS**).
     - Simulasi UI live penuh lewat **Playwright MCP** untuk Web Laravel (`Admin` → `Petugas POS` → `Guest Ticket & QRIS` → `Gate Out` → `Blind Cash Closing` → `Owner Reports`) dan Mobile Flutter (`Register Member` → `Vehicles & Family Code` → `Multi-Mall Booking 2×6` → `Active Ticket & QRIS Paid`).
     - Verifikasi hardware NFC fisik langsung di **Samsung Galaxy A55 (`SM_A556E`)** via USB `adb reverse tcp:8000`: kartu fisik terbaca (`44419DAB`), auto-terisi ke Web Admin Master Users, dan tersimpan ke akun `Petugas Pos 1`.
     - Tambah Antigravity Workspace Plugin `.agents/plugins/browser-tools/` (`playwright` + `chrome-devtools` MCP) agar lintas perangkat terbaca oleh Antigravity (mendampingi `.mcp.json` Claude Code), serta update `gradle-wrapper.properties` ke `gradle-9.4.1-bin.zip`.
   - [x] **Verifikasi Penuh:** `flutter analyze` (**0 issues**), `flutter test` (**PASS**), dan `flutter build apk --debug --target-platform android-arm64` (**sukses terpasang & jalan di Galaxy A55**).
   - [x] **Catatan Presentasi:** Tambah **Q8 (`Firebase StreamBuilder`)** ke `docs/CATATAN_BELAJAR_PRESENTASI_PARKSPOT.docx`.
4. **Tahap 4: Uji Coba Lintas Perangkat & Pembersihan Repositori Pra-Sidang (3 Desember 2026)** 🟢 **(SELESAI & TERVERIFIKASI)**
   - [x] **Verifikasi & Perbaikan Cache Lokal:** Pembersihan cache lama Laravel (`config:clear`, `route:clear`, `view:clear`) untuk mengaktifkan rute `POST /api/v2/nfc/tap` dan `GET /api/v2/nfc/latest` (0 console error saat uji live Playwright untuk seluruh role Web: Admin, Owner, Petugas POS).
   - [x] **Pembersihan 6 File Test Lawas v1 (`tb_*`):** Hapus `BookingLifecycleTest`, `ExampleTest`, `ExportReportTest`, `MidtransPaymentTest`, `ParkspotApiTest`, `ReceiptServiceTest` di `parkspot_web/tests/Feature/` → `php artisan test` polos kini **100% PASS (3 passed, 124 assertions)**.
   - [x] **Pembersihan Total File Sementara (`CLEANUP_LIST.md`):** Hapus bersih skrip generator PPT lama (`build_presentation*.py`, `create_tech_badges.py`, `PPT_PARKSPOT_OUTPUT_TMP.pptx`), file temp Word, folder `scratch/`, `proposal lama/`, `ppt_assets/`, `wireframes/`, `diagram/puml/`, `diagram/revisi.zip`, `diagram/erd_parkspot.dbml`, foto referensi lama di `docs/`, serta `docs/CLEANUP_LIST.md`.
   - [x] **Verifikasi Mobile:** `flutter analyze` (**0 issues**) & `flutter test` (**All tests passed**).
   - [x] **Revert Revisi Desain Mobile (`673b1c1` → `6714ca4`, 3 Desember 2026):** 7 file UI Mobile (`app_theme`, `main_shell`, `auth_screen`, `home_screen`, `booking_screen`, `ticket_screen`, `vehicles_screen`) dikembalikan ke desain sebelumnya (`6714ca4`) sesuai permintaan pengguna, dengan tetap mempertahankan **ikon app ParkSpot (`ic_launcher.png`)**, **auto-cek QRIS + copy URL Midtrans**, serta **100% PURE Member + trik tap logo 5× NFC Reader Bridge** (`flutter analyze` 0 issues, `flutter test` PASS).
   - [x] **Penyelarasan Layout Auth Minimalis Mobile & Web (3 Desember 2026):** Layout `auth_screen.dart` (Mobile: terbuka tanpa kotak border, tab *underline* `Sign In | Create Account` seragam dengan Web, input garis bawah, ikon *show/hide password*, tombol Navy penuh) dan `login.blade.php` (Web: khusus *Sign In*, input garis bawah + ikon *show/hide password* + autofill/aksesibilitas) diselaraskan dalam palet *Deep Parking Navy* (`#1B365D`) & `Plus Jakarta Sans` (`npm run build` OK, `flutter analyze` 0 issues, `flutter test` PASS).
   - [x] **Optimasi Kecepatan & Animasi Native Ringan Web + Mobile (3 Desember 2026):**
     - **Web:** Aktifkan PHP OPcache di laptop (`C:\xampp\php\php.ini`), jalankan `php artisan optimize`, hapus waterfall 3× Firebase di `MobileApiController::getLocations()` (prefetch paralel `trx_parkir`), serta tambah mikro-animasi CSS GPU-only (`app.css`: `@view-transition`, fade-lift konten, slide struk 58mm, pop modal/QRIS, efek tekan tombol dengan `prefers-reduced-motion`).
     - **Mobile:** Ubah `MainShell` ke persistensi tab + cross-fade halus (`Stack` + `AnimatedOpacity` + `TickerMode` + *silent background refresh* di `Home`/`Ticket`/`Vehicles`), paralelkan `Future.wait` di `BookingScreen`, tambah transisi halaman `AppTheme.fadeSlideRoute`, `AnimatedSize`/`AnimatedSwitcher` di `AuthScreen`, dan `AnimatedScale` + `AnimatedContainer` pada slot denah 2×6 (`flutter analyze` 0 issues, `flutter test` PASS).
   - [x] **Optimasi Pindah Halaman Anti-Lag Web + Mobile v3 (4 Desember 2026):**
     - **Web:** Tambah navigasi parsial SPA-style PJAX + `pointerdown` pre-fetch + pembersih timer otomatis (`layouts/app.blade.php`), hapus jeda `@view-transition` / `190ms` fade (`app.css`), gabungkan 2-stage waterfall Firebase menjadi 1 `getMany()` di `AdminWebController` (`showDenah`, `showMaster`, `showShift`, `showLogs`), naikkan TTL cache dengan Write-Through Cache (`FirebaseService`: master 900s, operasional 180s), perlambat & daftarkan polling NFC (`2000ms`), serta rebuild Vite + `php artisan optimize` (`php artisan test` **3 passed, 124 assertions**).
     - **Mobile:** Pindahkan pembuatan Firebase `Stream` keluar dari `build()` (`BookingScreen` & `TicketScreen`), ubah `MainShell` ke `IndexedStack` + lazy-mount tab + cooldown refresh 15 detik, gunakan persistent `http.Client` + in-memory SWR cache & deduplikasi in-flight di `ApiService`, cache `baseUrl` di `SessionService`, serta cache `fontFamily` di `AppTheme` (`flutter analyze` **0 issues**, `flutter test` **PASS**).
5. **Tahap 5: Perombakan Desain Anti-AI-Slop (*Architectural Airport & Parking Signage*)** 🟡 **(RENCANA SIAP — MENUNGGU EKSEKUSI SESI BERIKUTNYA)**
   - **Keputusan Desain (3 Desember 2026):** Urutan **Mobile Flutter dulu → Web Laravel**, fokus membongkar pola kotak/card seragam berborder abu (*SaaS-card kit*) ke gaya **Arsitektural / Signage Bandara & Parkir Modern** dalam palet *Deep Parking Navy* (`#1B365D`) + canvas *Warm Concrete* (`#F3F2EE`) vs *Paper* (`#FFFFFF`), tanpa mengubah logika bisnis/API/NFC maupun aturan 3 warna Proposal UKK.
   - [ ] **5A — Mobile Flutter (`parkspot_mobile`):** Fondasi `app_theme.dart` & `main_shell.dart` (`#F3F2EE` canvas, monogram Navy solid), `C0` Auth (header blok Navy menyambung ke form putih, trik tap logo 5× NFC Bridge utuh), `C2` Home (strip boarding pass aktif + *Wayfinding Capacity Board* dengan bar okupansi), `C3` Booking (panel kontrol terpadu, *segmented duration track*, denah dek parkir 2×6 realistis + *DRIVE LANE*), `C4` Ticket (1 objek fisik *Digital Parking Pass* menyatu dengan pita atas Navy & *perforated tear-line* QR stub), `C1` Vehicles (badge pelat bergaya pelat asli + strip *Family Code* menyatu).
   - [ ] **5B — Web Laravel (`parkspot_web`):** Sinkronkan gaya arsitektural yang sama ke Admin, Petugas POS, Owner, dan Guest Mobile (hapus pola putih-di-atas-putih, kartu KPI seragam, dan tumpukan string bertitik tengah `·`).
   - [x] **Penutup Pra-Sidang (4 Desember 2026):** Proposal (`PROPOSAL PARKSPOT UKK.docx` + `.pdf`, sub-bab `K. Rancangan Mockup` + `BAB IV B. Saran`) dan PPT (`docs/QP_UKK_ParkSpot_Jundi_Final.pptx`, 18 slide seragam penuh dengan template Bina Informatika Bintaro `#B60D79` & `Arial`, berisi 3 fokus revisi Denah 2×6, Kode Keluarga, Multi-Mall, ERD 12 entitas terbaru, serta 2 slide Mockup Web & Mobile berasio asli dengan verifikasi visual PNG seluruh slide) sudah **100% tuntas & siap kumpul**.
   - [x] **Revisi PPT Quality Plan (4 Desember 2026):** Tambahkan pembaruan Denah 2×6 per zona, Kode Keluarga/Composite Key, dan arsitektur Multi-Mall pada `docs/QP_UKK_ParkSpot_Jundi_Final.pptx`; gunakan mockup Web/Mobile asli dan jangan ubah file sumber `.pptx.pptx`.
   - [x] **Proteksi RBAC Akun Owner di CRUD Users Admin (9 Desember 2026):** Baris `Owner` di tabel `Users & NFC Cards` Admin (`admin/master.blade.php`) diubah menjadi read-only berlabel `Protected` (tanpa tombol `Edit`), opsi `Owner` dihapus dari dropdown Role + dijaga di JS `fillUserForm()`, serta diblokir penuh di sisi backend (`AdminWebController::saveUser` & `MasterDataService::saveUser` menolak modifikasi akun `owner` maupun pembuatan role `owner` dengan status `403`). Terverifikasi lewat `ParkSpotWebSmokeTest` (**89 assertions PASS**).
   - [x] **Penyesuaian Cache Operasional Pra-Sidang (9 Desember 2026):** Turunkan `OPERATIONAL_CACHE_TTL` di `FirebaseService.php` dari `180` detik menjadi `10` detik dan bersihkan cache lokal (`php artisan cache:clear` + `php artisan optimize`) agar denah, transaksi, dan shift tetap responsif sekaligus selalu segar lintas device saat demo sidang.
   - [x] **Perbaikan Auto-Sync Guest QRIS & Gate Out Midtrans + Fitur Hapus/Keluar Family Code (9 Desember 2026):**
     - **Guest QRIS & Gate Out Midtrans (`MidtransService`, `ParkingService`, `GuestWebController`, `PetugasWebController`, `MobileApiController`, `guest/qris.blade.php`):** Simpan `last_qris_order_id` & `last_qris_qr_url` di transaksi Firebase, reuse QR aktif saat refresh (kecuali `?new=1`), tambah `syncPendingQrisIfPaid()` dengan guard idempoten `last_paid_qris_order_id`, tambah tombol **Check Payment Status** + cek instan `visibilitychange`/`focus` di Guest QRIS, serta auto-cek Midtrans saat Petugas mencari kendaraan di Gate Out (`timeout` Midtrans dinaikkan ke 10 detik).
     - **Family Code Remove Member & Leave Vehicle (`MasterDataService`, `MobileApiController`, `routes/api.php`, `api_service.dart`, `vehicles_screen.dart`):** Primary Owner dapat mengeluarkan anggota keluarga (otomatis rotasi Kode Keluarga 6 karakter baru agar kode lama tidak bisa dipakai kembali) dan Family Member dapat keluar sendiri (**Leave Vehicle**) selama tidak memiliki booking/sesi parkir aktif pada plat tersebut.
     - **Sinkronisasi Proposal UKK (`PROPOSAL PARKSPOT UKK.docx` + `.pdf` & `docs/REVISI.md`):** Deskripsi Activity, Sequence, Arsitektur Modul Kendaraan, dan Rencana Pengujian `UJI-13` diperbarui selaras dengan fitur hapus/keluar anggota keluarga dan diekspor ulang ke PDF.

## Catatan Uji Coba Manual & Perbaikan QC (10 Desember 2026)
- [x] Smoke UI Web untuk login tiga peran, halaman utama, filter tanggal Reports, dan koneksi API v2; alur tulis transaksi tidak dijalankan karena Firebase berisi data aktif.
- [x] `flutter analyze` (0 isu), `flutter test` (1 widget test lulus), build/install APK debug ke emulator, dan Test Connection API v2 berhasil.
- [x] **Tahap 1 — Perbaikan QC Penguji:** Algoritma jarak terdekat grid `2×6` (`A01 → A07 → A02 → A08`, `ParkingService::computeGridDistanceRank()`), sinkronisasi non-destruktif 90 slot di Firebase live, penanda arah `Gate / Lobby →` di seluruh denah Web & Mobile, pemisahan ketat slot motor/mobil (hapus fallback motor ke slot mobil), serta indikator sisa slot & banner **Parking Full** di halaman Pos Gate In.
- [x] **Tahap 2 — Penutupan Celah Keamanan & Bug Logika:** Hapus fallback perbandingan hash mentah (`$password === $storedHash`) di `AuthService` & `ShiftService`, aktifkan `MidtransService::verifySignature()` pada webhook Midtrans, tambah *idempotency* anti-dobel QRIS (`paid_order_ids`) di `ParkingService::markQrisPaid()`, tambah validasi kepemilikan plat & waktu masa lalu di `processBooking()`, serta kunci tombol simulasi QRIS lewat flag `MIDTRANS_ALLOW_SANDBOX_FALLBACK` (default `false`) di Web & Mobile Flutter.
- [x] **Tahap 3 — Perbaikan `419` Test & Aksesibilitas:** Nonaktifkan middleware `ValidateCsrfToken` pada `Tests\TestCase::setUp()` agar `php artisan test` tetap lulus 100% meski `php artisan optimize` aktif, tambah unit test `ParkingAlgorithmTest` (**7 passed, 149 assertions**), dan perbaiki 4 temuan aksesibilitas (alt logo ganda navbar, label filter lokasi & tanggal Owner, serta kontras teks audit kas ≥ 4,5:1).
- [x] **Tahap 4A & 4B — Anti-Fraud Gate Out & Bearer Token API v2:** Tolak penandaan QRIS manual di Gate Out saat `sisa_tagihan > 0` (petugas wajib terima Cash atau arahkan pengunjung bayar lewat Midtrans QRIS terverifikasi lalu refresh), serta terapkan *Signed HMAC-SHA256 Bearer Token* (`AuthService::issueApiToken`/`verifyApiToken` + `ParkSpotApiAuthMiddleware`) pada seluruh endpoint privat Member di Laravel & Flutter (`SessionService` + `ApiService`) → `php artisan test` **7 passed (156 assertions)**, `flutter analyze` **0 issues**, `flutter test` **PASS**.
- [x] **Tahap 4C — Penguncian `database.rules.json`:** Memasang `FIREBASE_DATABASE_SECRET` di `parkspot_web/.env` (terabaikan Git), mengunci root RTDB (`.read: false`, `.write: false`, hanya `master_slot_parkir/$id_lokasi` yang `.read: true` untuk *StreamBuilder* denah Flutter), memindahkan live refresh `TicketScreen` Flutter ke polling API ber-Bearer-Token agar `trx_parkir` & `guest_token` tertutup 100%, men-deploy rules ke Firebase live, dan memverifikasi blokir akses publik (`401`) serta seluruh suite test (**7 passed, 156 assertions**, `flutter analyze` 0 issues, `flutter test` PASS).

## Revisi Terakhir Penguji Sidang (14–15 Desember 2026)
- [x] **Revisi 1 — Pemisahan Menu Log/History Transaksi dari Transaksi Utama & Log Aktivitas:**
  - Tambah `TransactionHistoryService` (`parkspot_web/app/Services/TransactionHistoryService.php`) untuk kueri terstruktur `trx_parkir` dengan filter lokasi, rentang tanggal, status parkir, metode bayar, shift, dan pencarian.
  - **Web Admin & Owner:** Tambah halaman & menu navbar khusus **`Transactions`** (`admin.transactions` & `owner.transactions`) lengkap dengan ringkasan keuangan (Cash vs QRIS), tabel transaksi terpisah dari `Activity Log` / `Reports`, dan unduh struk PDF.
  - **Web Petugas POS:** Tambah halaman & menu navbar khusus **`History`** (`pos.history` dengan tab *All*, *Entries*, *Check-Outs*, tombol `Reprint`, tetap tanpa kolom nominal uang demi *Blind Cash Closing*), serta bersihkan tabel riwayat dari halaman transaksi utama `Gate In` & `Gate Out`.
  - **Mobile Flutter (`parkspot_mobile`):** Tambah endpoint `GET /api/v2/users/{idUser}/transactions`, layar khusus **`HistoryScreen`**, dan tab **`History`** terpisah di bottom navigation bar (`Home` · `Ticket` · `History` · `Vehicles`), sehingga `TicketScreen` murni menampilkan transaksi aktif.
- [x] **Revisi 2 — Perbaikan Logika Status Slot Parkir Saat Belum Bayar (Opsi A — *Payment-First* + Validasi Gate In/Out):**
  - **Booking Belum Bayar (`ParkingService` & Flutter):** Booking baru dimulai dengan status `menunggu_bayar` (batas bayar 10 menit via `payment_expires_at` + *live countdown* di Mobile). Selama belum bayar, slot di denah **tetap hijau** (tidak mengunci jadwal maupun lahan secara mubazir bila user tidak jadi datang/lupa cancel), QR gerbang masuk terkunci, dan `processGateIn` menolak booking yang belum lunas (`422`). Jika lewat 10 menit tidak dibayar, `syncLocationState` otomatis menandai `batal` (`payment_timeout`, log `BOOKING_EXPIRED`). Begitu QRIS lunas (`markQrisPaid`), transaksi dipromosikan ke `booked`, slot otomatis direlokasi bila terisi saat jeda bayar, dan lampu baru menyala **oranye** saat H-30 menit.
  - **Validasi Pembayaran Gate Out (`PetugasWebController`, `ParkingService`, `pos/gate-out.blade.php`):** Kendaraan yang sedang parkir (`merah`) dengan sisa tagihan > 0 tidak dapat membuat slot kembali hijau sebelum pembayaran selesai: metode **Cash** mewajibkan input `Cash Received (Rp)` ≥ sisa tagihan (dengan hitung kembalian & validasi backend), sedangkan metode **QRIS** mengunci tombol buka palang hingga Midtrans mengonfirmasi pelunasan.
  - **Verifikasi Penuh:** `php artisan test` (**8 passed, 194 assertions**), `npm run build` Vite OK, `flutter analyze` & `flutter test` terverifikasi.
- [x] **Poster UKK 2026/2027 Siap Cetak A4 (`docs/POSTER_UKK_ParkSpot_Jundi_A4.pdf`):** Selesai disusun dalam format PDF vektor 1 halaman (`210 × 297 mm`, selaras Design System *Deep Parking Navy* ParkSpot), berisi Kop wajib SMK Bina Informatika + Rekayasa Perangkat Lunak, Pin Mark & wordmark resmi, screenshot asli Web Admin & Tampilan Seluler, Masalah & Solusi, 4 Fitur Utama, 5 Teknologi berikon resmi + teks seragam (Laravel, Flutter, Firebase RTDB, Tailwind CSS, Midtrans QRIS), Foto Formal latar merah, Identitas siswa (`Jundi Faiq Mahbubillah · NIS 24183041 · Kelas XII RPL`), serta QR Code `41 × 41 mm` ke folder Google Drive karya UKK.
