# Panduan UI/UX & Design System ParkSpot

Dokumen ini menjadi acuan tunggal (*Single Source of Truth*) saat merancang layar di **OpenPencil → Figma** maupun saat implementasi kode di **Web Laravel (Tailwind CSS)** dan **Mobile Flutter**, agar seluruh tampilan konsisten dengan logo **Konsep 1** dan hasil revisi di [`docs/REVISI.md`](file:///c:/xampp/htdocs/parkspot/docs/REVISI.md).

---

## 1. Aset Brand Resmi (`ppt_assets/logos/`)
| Varian | File SVG (Vektor) | File PNG (Transparan HD) | Kegunaan |
| :--- | :--- | :--- | :--- |
| **App Icon (1:1)** | `parkspot_app_icon.svg` | `parkspot_app_icon.png` | Ikon aplikasi Flutter (Android/iOS) & *splash screen* |
| **Pin Mark** | `parkspot_pin_mark.svg` | `parkspot_pin_mark.png` | Favicon browser, ikon mini sidebar, watermark |
| **Logo Horizontal** | `parkspot_logo_horizontal.svg` | `parkspot_logo_horizontal.png` | Navbar Web Admin/Petugas/Owner, halaman Login, & PPT |
| **Monokrom 58mm** | `parkspot_logo_mono_58mm.svg` | `parkspot_logo_mono_58mm.png` | Header cetak **Struk Thermal 58mm** & PDF DomPDF |

---

## 2. Token Desain & Syarat Wajib Pengerjaan (*Deep Parking Navy — Modern Operational*)

Arah desain final yang disepakati untuk seluruh 5 role ParkSpot adalah ***Deep Parking Navy — Modern Operational***: modern, tenang, kontras tinggi, bebas *AI slop* biru neon Tailwind maupun kesan e-commerce, dengan hierarki kasir yang cepat dipindai dalam 0,2 detik.

### A. Palet Warna Resmi (Dikunci Final untuk Seluruh Role)
- **Primer & Aksen Brand (Nuansa Rambu Parkir & Bandara Modern):**
  - Deep Parking Navy (Tombol aksi utama, border fokus, teks aktif, badge `SLOT`, `Park` di logo): `#1B365D`
  - Steel Blue (Aksen sekunder, `Spot` di logo, tautan penting seperti *Karcis hilang?*): `#2E5A88`
  - Soft Navy Tint (Menu aktif, ikon logo, pemilih jenis kendaraan aktif): `#EEF2F6`
- **Netral Hangat (Bukan Slate Kebiruan Tailwind):**
  - Latar Halaman (*Canvas*): `#F7F7F5`
  - Meja Struk / Track Tab (Kontras Ringan): `#EFEFEC` / `#EAEAE6`
  - Permukaan Kartu, Sidebar, & Top Bar: `#FFFFFF`
  - Surface Ringan (Pill/Avatar): `#F4F4F5`
  - Border Halus: `#E4E4E7` (`#D4D4D8` untuk border tombol sekunder)
  - Text Primary: `#18181B`
  - Text Secondary: `#52525B` *(lolos kontras WCAG AA $\ge$ 4.5:1)*
- **Warna Status Semantik (Lampu Parkir & Audit — Seragam di Semua Role):**
  - 🟢 **Hijau (`#16A34A` / teks `#15803D` / bg `#DCFCE7` / `#F0FDF4`):** Slot Kosong, Status Lunas, Shift Aktif
  - 🟠 **Oranye (`#EA580C` / teks `#C2410C` / bg `#FFF7ED`):** Slot Booking H-30 menit, Relokasi Overstay
  - 🔴 **Merah (`#DC2626` / teks `#991B1B` / bg `#FEF2F2` / `#FEE2E2`):** Slot Terisi, Overstay, Peringatan Selisih Jam QRIS (dengan garis kiri `4px #DC2626`), Tutup Shift, & Sorotan Audit Kas/Absen Darurat

### B. Tipografi & Geometri
- **Font UI:** `Plus Jakarta Sans` (*sentence case* natural — 100% stabil di OpenPencil, Web, & Flutter; hindari `IBM Plex Sans` yang bermasalah pada rendering variable font di CanvasKit OpenPencil dan hindari `ALL CAPS` paksa).
- **Font Operasional (Pelat, Nominal, Kode Slot, Jam, & Struk 58mm):** `JetBrains Mono` (*tabular-nums* agar nominal Rupiah & pelat sejajar lurus).
- **Radius Modern Konsisten:** Kartu `10px`, Tombol/Input/Badge `6px–8px`, Pill lokasi/avatar `9999px`. Tanpa gradien dekoratif, tanpa bayangan berat, tanpa *nested cards* bertumpuk.

### C. Syarat Wajib Setiap Pengerjaan Layar (Anti-AI-Slop & UX Cepat-Pindai)
1. **Pelat Nomor & Nominal Menjadi Fokus Utama:** Di layar pos kasir, kotak pelat nomor tampil besar (`26–30px` `JetBrains Mono`, border fokus `1.5px #1B365D`) dan nominal tagihan tampil besar (`34px` `JetBrains Mono` bold) agar terbaca instan.
2. **Detail Informasi Terstruktur (*Label → Nilai* 0 Detik Mikir):** Hindari menumpuk info mobil dalam 1 kalimat panjang bertitik `·`. Pecah rapi ke kolom *Label → Nilai* dipisah garis vertikal tipis `1px #E4E4E7` (contoh: `SLOT A04` | `Lantai & Zona` | `Kendaraan & Tarif` | `Waktu Masuk`).
3. **Kertas Thermal 58mm Sungguhan:** Lebar sempit (`256px`), monospace, garis putus-putus, **tepi bergerigi (*sawtooth*) atas & bawah** di atas meja hangat `#EFEFEC`, QR tajam (karcis masuk), total tebal tanpa barcode (struk keluar), plus tombol *Dual-Action* (`Cetak Struk (58mm)` & `Unduh PDF`).
4. **Tombol Aksi Tabel Nyata & *Blind Cash Closing*:** Di tabel riwayat, `Cetak Ulang` berupa tombol kecil berborder rapi (`#D4D4D8`, radius `6px`, teks `#1B365D`). Di Gerbang Keluar & Tutup Shift, dilarang menampilkan total kas tunai sistem sebelum kasir submit.
5. **Peringatan Kritis Tegas Tanpa Gimmick:** Peringatan selisih jam QRIS memakai blok lebar `#FEF2F2` dengan garis kiri `4px #DC2626`. Nol teks ngarang (`Epson`, `PN532`, `Ultrasonic`, `Loop Sensor`, `ANPR`, `Truk/Box`, `Member VIP`, `Toleransi 15/25m`, `PIN 6 digit`, `Barcode`, atau footer versi).

### D. Komponen Wajib Lintas Platform
1. **Grid Denah Parkir Statis 2×6 (Maksimal 12 Slot/Zona):** Kode Slot (`A01`–`A12`, `JetBrains Mono`), status warna (🟢/🟠/🔴), dan pelat nomor / status singkat.
2. **Pratinjau Struk 58mm + Tombol *Dual-Action*** (`Cetak Struk (58mm)` & `Unduh PDF`, cap `[CETAK ULANG]` saat reprint).
3. **Indikator Lokasi/Cabang (Multi-Mall):** Terkunci (*read-only*) pada Petugas; *dropdown switcher* pada Admin/Owner; kartu pilihan mall pada Member.

---

## 3. Struktur Halaman UI/UX di OpenPencil (5 Role — 21 Layar `v2` Minimalis)

Seluruh desain UI/UX ParkSpot telah dikerjakan di **OpenPencil** (5 halaman terpisah per role). Versi **`v2` (Minimalisme Fungsional)** diletakkan di sebelah kanan `v1` dengan standar final:
- **Highlight Tombol Tunggal:** Pilihan opsi aktif (`Mobil/Motor`, `Tunai/QRIS Loket`, tab/menu aktif) memakai warna lembut (`#EEF2F6` + border `1.5px #1B365D`), sehingga **hanya 1 tombol eksekusi utama** yang memakai fill solid `#1B365D`.
- **Gerbang Keluar Tanpa Input Uang Diterima/Kembalian:** Nominal dihitung otomatis sistem; petugas cukup melihat tagihan/selisih, memilih metode bayar, lalu klik konfirmasi & buka palang.
- **Warna Denah Slot 2×6 Adem & Jelas:** Kosong (`#F0FDF4` + border `#4ADE80`), Booking (`#FFF7ED` + border `#FB923C`), Terisi (`#F4F4F5` + border `#8A8A93`), Overstay (`#FEE2E2` + border `2px #DC2626` + badge merah `Overstay` — bukan blok merah pekat).

| No | Role / Platform | Nama Halaman di OpenPencil | Ukuran Layar | Layar `v2` yang Tersedia |
| :---: | :--- | :--- | :---: | :--- |
| **1** | **Web Petugas POS** | `Page 1` *(Web Petugas POS)* | `1440×900` | 🟢 **6 Layar `v2`:** `A0 v2. Login Web`, `A1 v2. Buka Shift Kasir`, `A2a v2. Gerbang Masuk`, `A2b v2. Gerbang Keluar`, `A3 v2. Tutup Shift`, `A4 v2. Denah Slot (2×6)` |
| **2** | **Web Mobile Guest** | `Role 2 — Web Mobile Guest` | `390×844` | 🟢 **4 Layar `v2`:** `B1 v2. Karcis Digital & Argo`, `B2 v2. Denah Panduan (2×6)`, `B3a v2. Pembayaran QRIS`, `B3b v2. Lunas & QR Keluar` |
| **3** | **Mobile Member (Flutter)** | `Role 3 — Mobile Member (Flutter)` | `390×844` | 🟢 **5 Layar `v2`:** `C0 v2. Masuk Akun Member`, `C1 v2. Profil & Kendaraan`, `C2 v2. Beranda & Pilih Mall`, `C3 v2. Booking Time-First & Denah 2×6`, `C4 v2. Tiket Aktif, Relokasi & QRIS` |
| **4** | **Web Admin** | `Role 4 — Web Admin` | `1440×900` | 🟢 **4 Layar `v2`:** `D1 v2. Dashboard Monitoring Denah (2×6)`, `D2 v2. Master Lokasi, Tarif & Reset Plat`, `D3 v2. Jadwal Shift & Tutup Paksa`, `D4 v2. Log Aktivitas` |
| **5** | **Web Owner** | `Role 5 — Web Owner` | `1440×900` | 🟢 **2 Layar `v2`:** `E1 v2. Rekap Pendapatan Multi-Mall & Audit Shift`, `E2 v2. Kelola Jadwal Shift & Tutup Paksa (Owner)` |

> **Arsip Draf Google Stitch (Referensi Lama):** Role 1 (`10274634024479243079`), Role 2 (`9270633571946093993`), Role 3 (`9250260375213188722`), Role 4 (`10055703727946934483`), Role 5 (`10898913735978887920`). Alur aktif berpindah ke **OpenPencil**.

---

## 4. Checklist Kelengkapan Layar (19/19 Layar Selesai di OpenPencil)

### Role 1 — Web Petugas POS (Desktop `1440×900`) — 🟢 *5/5 Selesai & Terverifikasi Visual*
- [x] **A1. Layar Buka Shift** (Tap NFC HP vs Password Darurat + info jadwal shift)
- [x] **A2a. Pos Gerbang Masuk** (Input pelat fokus utama, Pindai QR Booking, alokasi slot terstruktur 4 kolom `SLOT A04`, Pratinjau Karcis 58mm bergerigi *Dual-Action*, tabel riwayat dengan tombol `Cetak Ulang`)
- [x] **A2b. Pos Gerbang Keluar** (Pindai QR / Karcis hilang ketik pelat, peringatan merah tegas selisih jam QRIS tanpa toleransi fiktif, Tunai/QRIS Loket, Pratinjau Struk 58mm *Dual-Action* tanpa barcode, *Blind Cash Closing*)
- [x] **A3. Layar Tutup Shift (*Blind Cash Closing*)** (Ringkasan sesi non-nominal, input uang fisik, berita acara, otorisasi NFC/Darurat)
- [x] **A4. Denah Slot Parkir (Grid 2×6)** (Filter Lantai/Zona, 12 slot statis 2×6 warna 🟢/🟠/🔴)

### Role 2 — Web Mobile Guest (Mobile Web `390×844`, Tanpa Login) — 🟢 *4/4 Selesai & Terverifikasi Visual*
- [x] **B1. Karcis Digital & Argo Berjalan** (Akses token karcis, info kendaraan terstruktur 2×2, badge `SLOT A04`, tagihan berjalan, tombol Bayar QRIS & Lihat Denah)
- [x] **B2. Denah Panduan Slot (2×6)** (Highlight lokasi slot kendaraan tamu `A04 Anda` pada Grid 2×6 lengkap `A01`–`A12`)
- [x] **B3a. Pembayaran QRIS (Midtrans)** (Total tagihan, kode QRIS, status menunggu pembayaran, tombol Cek Status & Buat QR Baru)
- [x] **B3b. Lunas & QR Gerbang Keluar** (Status lunas, QR gerbang keluar, info aturan selisih jam di gerbang keluar, tombol Unduh Struk PDF 58mm)

### Role 3 — Mobile Member (Flutter `390×844`) — 🟢 *4/4 Selesai & Terverifikasi Visual*
- [x] **C1. Profil & Kendaraan (Kode Keluarga)** (Owner Utama + Kode Keluarga 6 digit maks. 2 akun + Anggota Keluarga + info reset plat STNK)
- [x] **C2. Beranda & Pilih Mall (Multi-Mall)** (Banner shortcut tiket aktif + kartu 3 cabang mall dengan tarif & ketersediaan slot)
- [x] **C3. Booking *Time-First* & Denah 2×6** (Pilih Tanggal/Jam/Durasi → buffer +30 menit otomatis → tombol 1-klik *"Pilihkan Slot Terdekat"* → Grid 2×6 → biaya booking awal 1 jam non-refundable)
- [x] **C4. Tiket Aktif, Relokasi & QRIS** (Banner oranye relokasi otomatis overstay `A03 → A05` tanpa biaya tambahan, QR gerbang masuk, jadwal & batas kedatangan 15 menit)

### Role 4 — Web Admin (Desktop `1440×900`) — 🟢 *4/4 Selesai & Terverifikasi Visual*
- [x] **D1. Dashboard Monitoring Denah (2×6)** (Multi-Mall Switcher, 4 KPI operasional, filter Lantai/Zona, Grid 2×6 dengan sorotan merah `A03 OVERSTAY`)
- [x] **D2. Master Lokasi, Tarif & Reset Plat** (Tabel `master_lokasi` 3 mall dengan soft-delete, `master_tarif` 4 komponen resmi, panel *Reset / Cabut Kepemilikan Plat* anti-troll STNK)
- [x] **D3. Master Jadwal Shift & Tutup Paksa** (Jadwal Shift 1 & Shift 2, tabel shift berjalan sorot merah absen `Password Darurat`, tombol `Tutup Paksa Shift`)
- [x] **D4. Log Aktivitas (Read-Only)** (Filter lokasi/tanggal/kategori + badge `Read-Only`, sorotan merah anomali selisih kas, tutup paksa shift, dan password darurat)

### Role 5 — Web Owner (Desktop `1440×900`) — 🟢 *2/2 Selesai & Terverifikasi Visual*
- [x] **E1. Rekap Pendapatan Multi-Mall & Audit Shift** (Filter Semua Mall + Ekspor PDF/Excel, pemisahan KPI & tabel Kas Tunai Laci vs Non-Tunai QRIS Bank, tabel Audit *Blind Cash Closing* dengan sorotan merah selisih kas & absen darurat)
- [x] **E2. Kelola Jadwal Shift & Tutup Paksa (Owner)** (Kontrol jadwal & daftar shift berjalan lintas 3 mall + panel eksekusi *Tutup Paksa Shift* dengan blind input uang fisik & berita acara wajib)

---

## 5. Catatan Audit Konsistensi `v2` (Daftar Polesan Sebelum Tahap Ngoding)

Hasil pengecekan menyeluruh seluruh 21 layar `v2` di OpenPencil (27 November 2026) — item di bawah dicatat untuk dirapikan sebelum/saat implementasi:

### A. Konsistensi Navbar, Sidebar & Header
- [ ] **Pola navigasi & ukuran logo web:** Role 1 (`A0–A4 v2`) memakai Top Bar dengan Monogram `P` `36×36`, sedangkan Role 4 & 5 (`D1–E2 v2`) memakai Sidebar kiri `220px` dengan Monogram `P` `32×32`. Putuskan konsistensi ukuran logo & pola navigasi antar-role web (dan putuskan apakah logo final memakai Monogram `P` atau Logo Konsep 1 ikon Pin di `ppt_assets/logos/`).
- [ ] **Lebar Sidebar Admin (`D1–D4 v2`):** Lebar `220px` terlalu sempit hingga menu `Pengguna & Kendaraan` nyaris menempel garis kanan sidebar — perlu dilebarkan ke `240–248px`.
- [ ] **Divider pojok kanan Top Bar Owner (`E1–E2 v2`):** Garis vertikal pemisah antara `Owner` dan `Keluar Akun` hilang (berbeda dari Role 1 & Role 4 yang memakai `Nama | Keluar Akun`).
- [ ] **Top Bar `E2 v2` (Owner Shift):** Hapus tombol `Ekspor PDF`, `Ekspor Excel`, dan pemilih tanggal yang terbawa dari halaman rekap (`E1 v2`); tambahkan tombol `+ Tambah Jadwal` sejajar judul halaman seperti di `D3 v2`.
- [ ] **Header Mobile Role 3 (`C1`, `C2`, `C4 v2`):** Samakan elemen pojok kanan atas (saat ini berubah-ubah antara teks `Member`, avatar `AP`, dan teks `Tiket Booking`).

### B. Kejanggalan Logika / Alur
- [ ] **`B2 v2` (Denah Panduan Guest):** Hapus tampilan pelat nomor mobil pengunjung lain dan info overstay orang lain dari layar tamu; cukup tampilkan status slot dan hanya pelat tamu sendiri (`B 1945 KPS` di `A04 Anda`).
- [ ] **`D4 v2` (Log Aktivitas Admin):** Samakan dropdown lokasi Top Bar dengan filter lokasi di bawahnya (`Semua Lokasi` agar tidak bentrok dengan `Bintaro Jaya Xchange Mall`), dan nonaktifkan highlight biru pada tombol `Hanya Anomali (3)` selama seluruh 7 baris sedang ditampilkan.
- [ ] **`A2b v2` (Gerbang Keluar Kasir):** Hapus tulisan `[CETAK ULANG]` di bawah kertas struk transaksi keluar baru (cap hanya muncul di dalam struk saat `reprint_count >= 1`).

### C. Detail Mikro UI & Warna
- [ ] **Garis divider `C1 v2`:** Ganti garis bawah `Kendaraan Terdaftar` dari hitam pekat `1.5px #18181B` menjadi abu tipis `1px #E4E4E7` agar seragam dengan seluruh layar lain.
- [ ] **Radius Plat TNKB & border tombol sekunder:** Seragamkan radius Plat TNKB (`4px` atau `6px`) serta warna border tombol sekunder (saat ini tercampur `#D4D4D8` dan `#8A8A93`).
- [ ] **Sinkronisasi detail denah `A4 v2` vs `D1 v2`:** Samakan keterangan slot `A05` (relokasi dari `A03`) dan tinggi `Jalur Kendaraan`.
- [ ] **`D2 v2` (Master Tarif):** Ganti warna teks nominal kolom `Overstay / Jam` dari merah `#DC2626` ke warna netral/oranye agar tidak terbaca seperti error.
- [ ] **`D3 v2` (Shift Admin):** Samakan gaya tombol `Tutup Paksa` antar baris petugas aktif (tidak hanya baris `Raka` yang solid merah).
- [ ] **Teks *wrap* patah tanggung:** Rapikan `Rp 5.000/jam` di `B1 v2` (kata `jam` turun sendiri) dan `2 Jam · s.d. 15:00` di `C3 v2` (`15:00` turun sendiri).
