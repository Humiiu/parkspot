# Panduan UI/UX & Design System ParkSpot

Dokumen ini menjadi acuan tunggal (*Single Source of Truth*) saat merancang layar di **Google Stitch** maupun saat implementasi kode di **Web Laravel (Tailwind CSS)** dan **Mobile Flutter**, agar seluruh tampilan konsisten dengan logo **Konsep 1** dan hasil revisi di [`docs/REVISI.md`](file:///c:/xampp/htdocs/parkspot/docs/REVISI.md).

---

## 1. Aset Brand Resmi (`ppt_assets/logos/`)
| Varian | File SVG (Vektor) | File PNG (Transparan HD) | Kegunaan |
| :--- | :--- | :--- | :--- |
| **App Icon (1:1)** | `parkspot_app_icon.svg` | `parkspot_app_icon.png` | Ikon aplikasi Flutter (Android/iOS) & *splash screen* |
| **Pin Mark** | `parkspot_pin_mark.svg` | `parkspot_pin_mark.png` | Favicon browser, ikon mini sidebar, watermark |
| **Logo Horizontal** | `parkspot_logo_horizontal.svg` | `parkspot_logo_horizontal.png` | Navbar Web Admin/Petugas/Owner, halaman Login, & PPT |
| **Monokrom 58mm** | `parkspot_logo_mono_58mm.svg` | `parkspot_logo_mono_58mm.png` | Header cetak **Struk Thermal 58mm** & PDF DomPDF |

---

## 2. Token Desain & Syarat Wajib Pengerjaan (*Parking Signage System*)

Arah desain resmi ParkSpot adalah **Papan Rambu & Tiket Parkir (*Parking Signage*)** — fungsional, tegas, berhierarki kuat, bukan "clean SaaS" generik buatan AI. Dirancang untuk operasional pos parkir berjam-jam (siang terik maupun pos redup) dan kejelasan instan di layar ponsel.

### A. Palet Warna Resmi (Wajib Persis, Tanpa Warna Dekoratif Tambahan)
- **Primer & Aksen Marka Jalan:**
  - Deep Parking Navy (Primer / Sidebar / Header / Border Pelat): `#0B1F3A`
  - Kuning Marka Jalan (KHUSUS Aksi Utama Dominan, Item Aktif, & Highlight Slot): `#FFC800` *(selalu dipasangkan dengan teks `#0B1F3A`, rasio kontras 13.5:1)*
  - Biru Rambu (Info & Tautan Penting): `#0B4EA2`
- **Netral Hangat (Bukan Abu Dingin Tailwind):**
  - Latar Halaman: Off-White Hangat `#F4F4F0`
  - Meja Struk / Tab Nonaktif (Kontras Ringan): `#E7E7E1`
  - Permukaan Kartu: `#FFFFFF`
  - Border Tegas / Halus: `#D4D4CE` / `#E4E4E0`
  - Text Primary: `#0F172A`
  - Text Secondary: `#5B6472`
- **Warna Status Semantik (Hanya untuk Makna — Dipisahkan Tegas dari Kuning Tombol `#FFC800`):**
  - 🟢 **Sukses / Kosong / Lunas / Shift Aktif:** `#16A34A` (`#15803D` untuk teks kontras AA)
  - 🟠 **Peringatan / Booking H-30m / Relokasi Slot:** Oranye Tua `#EA580C` / `#C2410C` *(tidak memakai kuning pucat agar tidak bentrok dengan tombol aksi `#FFC800`)*
  - 🔴 **Bahaya / Terisi / Overstay / Selisih Jam QRIS / Tutup Shift:** `#DC2626` (teks gelap `#991B1B` di atas `#FEF2F2` dengan garis kiri tebal `5px #DC2626`)
- **Kontras Wajib:** Minimal **WCAG AA `4.5:1`** untuk seluruh teks.

### B. Tipografi & Geometri
- **Font UI:** `IBM Plex Sans` (tegas & industrial-modern; alternatif yang diizinkan: `Barlow` / `Inter Tight`).
- **Font Operasional (Pelat, Nominal, Kode Slot, Jam, & Struk 58mm):** `JetBrains Mono` (*tabular-nums* agar angka sejajar lurus).
- **Skala Kontras Jelas:** Pelat nomor (`32–38px` bold) & nominal tarif (`38–40px` bold) menjadi elemen terbesar di layar; label terkecil tetap terbaca (`>= 12px` untuk elemen UI).
- **Radius Tegas & Konsisten:** **`4px–6px`** (`rounded` / `rounded-md`) dengan elemen bersudut tajam (`0px`) sebagai kontras papan rambu. **Hindari** sudut terlalu membulat di semua elemen (`rounded-full` / `rounded-xl` seragam), gradien ungu/biru, *glassmorphism*, bayangan tebal, dan emoji sebagai ikon.

### C. 10 Syarat Wajib Setiap Pengerjaan Layar (Anti-AI-Slop Checklist)
1. **Pelat Nomor adalah Raja Layar:** Di layar operasional pos, tampilkan kotak pelat bergaya pelat asli (border tebal `2.5px #0B1F3A`, monospace sangat besar) sebagai titik fokus utama.
2. **Satu Aksi Utama Sangat Dominan per Layar:** Tombol CTA utama (`h=54px`, `#FFC800` + teks `#0B1F3A` bold); aksi sekunder (`Unduh PDF`, `Pindai QR`, `Cetak Ulang`) harus jelas lebih kecil dan netral.
3. **Nominal & Tarif Terbaca dari Jauh:** Tampilkan nominal besar dengan font monospace *tabular* + rincian hitung transparan (misal Total − QRIS = Sisa).
4. **Hierarki Tanpa Badge Pil Pastel Berlebihan:** Gunakan jarak, ukuran, dan bobot font (serta kolom *Label → Nilai* dipisah garis vertikal tipis `1px`) agar informasi terbaca dalam 0,2 detik tanpa mikir. Maksimal 1 indikator status per area.
5. **Beda Bobot Antar Zona (Bukan Kartu Putih Seragam Semua):** Pisahkan bobot navigasi gelap (`#0B1F3A`), area kerja terang (`#F4F4F0` + blok input putih `#FFFFFF`), dan meja cetak kontras (`#E7E7E1`).
6. **Tab Papan Penunjuk Tegas:** Gunakan blok penanda lebar (`GERBANG MASUK` / `GERBANG KELUAR`, latar `#0B1F3A` + garis bawah `#FFC800`) alih-alih *segmented pill* ala iOS/shadcn.
7. **Minimalkan Ikon:** Hindari ikon outline generik di setiap tab/judul/baris tabel; gunakan ikon sederhana hanya pada elemen kunci (`Mobil`/`Motor`, `Cetak`/`Unduh`).
8. **Kertas Thermal 58mm Sungguhan:** Lebar sempit (`264px`), monospace, garis putus-putus, **tepi bergerigi (*sawtooth*) atas & bawah**, QR code tajam (karcis masuk), total tebal (struk keluar, tanpa barcode), diletakkan di atas latar kontras `#E7E7E1` + tombol *Dual-Action* (`Cetak Struk (58mm)` & `Unduh PDF 58mm`).
9. **Tabel Riwayat Longgar & Tombol Aksi Nyata:** Jam monospace di kiri, pelat tebal, dan aksi `Cetak Ulang` berupa **tombol berborder tegas (`#0B1F3A`)** — bukan tautan biru polos. *(Di Gerbang Keluar, tetap dilarang menampilkan total kas tunai demi Blind Cash Closing!)*
10. **Peringatan Kritis Berupa Blok Penuh Tegas:** Peringatan selisih jam QRIS / karcis hilang memakai blok lebar dengan garis kiri tebal `5px #DC2626` dan kontras teks tinggi — bukan banner kuning pucat.

### D. Komponen Wajib Lintas Platform
1. **Grid Denah Parkir Statis 2×6 (Maksimal 12 Slot/Zona):** Kode Slot (`A01`–`A12`), status warna (🟢/🟠/🔴), dan pelat nomor / status singkat.
2. **Pratinjau Struk 58mm + Tombol *Dual-Action*** (`Cetak Struk (58mm)` & `Unduh PDF 58mm`, cap `[CETAK ULANG]` saat reprint).
3. **Indikator Lokasi/Cabang (Multi-Mall):** Terkunci (*read-only*) pada Petugas; *dropdown switcher* pada Admin/Owner; kartu pilihan mall pada Member.

---

## 3. Proyek Google Stitch Terpisah per Role (Progres UI/UX)

Lima proyek terpisah per role dibuat di akun Google Stitch. **Role 1 (Web Petugas POS)** telah dibuat ulang bersih dalam 1 prompt penuh 5 layar (menggunakan *Design System* baru `assets/0a0fefeecd1047c58a236defa5788df7` tanpa bug font Times New Roman). Empat role lainnya (Role 2–5) masih berstatus **draf awal** dan akan dibedah ulang **1 role per 1 role** (1 prompt penuh seluruh halaman role) sebelum dipoles di Figma:

| No | Role / Platform | Nama Proyek di Google Stitch | Project ID | Status & Layar yang Ada |
| :---: | :--- | :--- | :--- | :--- |
| **1** | **Web Petugas POS** | `ParkSpot — 1. Web Petugas POS` | `10274634024479243079` | 🟢 **5 Layar Lengkap (1 Prompt Penuh, 0 Duplikat):** A1 Buka Shift, A2a Gerbang Masuk, A2b Gerbang Keluar, A3 Tutup Shift (*Blind Closing*), A4 Denah Slot 2×6 *(tinggal polesan teks minor di Figma/HTML)* |
| **2** | **Web Mobile Guest** | `ParkSpot — 2. Web Mobile Guest` | `9270633571946093993` | 🟡 Draf Awal: Karcis Digital Tamu, Argo Berjalan & Denah 2×6 |
| **3** | **Mobile Member (Flutter)** | `ParkSpot — 3. Mobile Member (Flutter)` | `9250260375213188722` | 🟡 Draf Awal: Booking *Time-First*, Tombol Slot Terdekat & Grid 2×6 |
| **4** | **Web Admin** | `ParkSpot — 4. Web Admin` | `10055703727946934483` | 🟡 Draf Awal: Dashboard Multi-Mall, Monitoring Denah 2×6 & Shift Aktif |
| **5** | **Web Owner** | `ParkSpot — 5. Web Owner` | `10898913735978887920` | 🟡 Draf Awal: Rekap Multi-Mall Tunai vs QRIS & Audit *Blind Closing* |

### Prinsip Desain Anti-AI-Slop & Alur Kerja Berikutnya
- **Fokus 1 Role per 1 Role sampai Matang**: Bedah struktur, isi riil, dan tampilan satu role terlebih dahulu sampai disepakati pengguna sebelum berpindah ke role berikutnya (menunggu pilihan role pertama dari pengguna).
- **Nol Teks Ngarang / Gimmick**: Hapus label fiktif atau tidak sesuai aturan (seperti `SLA 99.98%`, `SHA-256`, `ANPR`, `PPN 11%`, `Live Sensor`, serta toleransi 15/25 menit pasca-QRIS). Gunakan 100% data riil dari 12 entitas di [`docs/REVISI.md`](file:///c:/xampp/htdocs/parkspot/docs/REVISI.md).
- **Aturan 90-8-2 & Tanpa *Nested Cards***: Sekitar 90% tampilan menggunakan warna netral bersih (`#FFFFFF` / `#F8FAFC` / `#0F172A`), 8% warna brand (`#16327A` / `#1E64EC`) hanya untuk aksi utama, dan 2% warna status (Hijau/Oranye/Merah) khusus untuk indikator slot parkir serta anomali kritis. Hindari kartu bertumpuk di dalam kartu agar tetap lega.
- **Lanjut ke Figma**: Setelah struktur tiap role rapi di Stitch, hasil akhir diekspor dan dipoles di Figma sebelum implementasi Laravel & Flutter.

---

## 4. Urutan Pengerjaan Layar Lanjutan di Figma (Turunan dari Fondasi)

### Tahap A — Web Petugas POS (Desktop) — 🟢 *5 Layar Selesai di Stitch (`10274634024479243079`), Siap Poles Minor di Figma*
- [x] **A1. Layar Buka Shift** (Tap NFC HP vs Password Darurat + info jadwal shift) *(catatan Figma: lebarkan kartu tengah & hapus footer PN532)*
- [x] **A2a. Pos Gerbang Masuk** (Scan QR Booking / Input Pelat, alokasi slot terdekat `A04`, relokasi overstay, Pratinjau Karcis 58mm *Dual-Action*) *(catatan Figma: hapus `Truk/Box`, `Denda Rp 25.000`, `Kontrol Palang`, `Sensor Loop OK`, & tempel logo SVG resmi)*
- [x] **A2b. Pos Gerbang Keluar** (Scan QR / Karcis Hilang ketik pelat, strip amber selisih jam QRIS, Tunai/QRIS Loket, Pratinjau Struk 58mm *Dual-Action*, tabel tanpa total kas) *(catatan Figma: ganti `Member Platinum` → `Member`, hapus barcode struk & teks `Loop Sensor`)*
- [x] **A3. Layar Tutup Shift (*Blind Cash Closing*)** (Ringkasan sesi non-nominal, input uang fisik, berita acara, otorisasi NFC/Darurat) *(catatan Figma: hapus catatan bawah `Latency 14ms`)*
- [x] **A4. Denah Slot Parkir (Grid 2×6)** (Filter Lantai/Zona, 12 slot statis 2×6 warna 🟢/🟠/🔴) *(catatan Figma: hapus teks `REAL-TIME TELEMETRY` & `SENSOR: ULTRASONIC`)*

### Tahap B — Web Mobile Guest (Mobile Web, Tanpa Login)
- [ ] **B1. Karcis Digital & Argo Berjalan** (via `?t=guest_token`, tombol Bayar QRIS & Lihat Denah)
- [ ] **B2. Denah Panduan 2×6 & Pembayaran QRIS** (QRIS + status Lunas)

### Tahap C — Mobile Member (Flutter Android/iOS)
- [ ] **C1. Login / Register & Profil Kendaraan** (Daftar plat + Kode Keluarga 6 digit maks. 2 akun)
- [ ] **C2. Beranda & Pilih Mall (Multi-Mall Switcher)** (Kartu mall + tarif + jumlah slot kosong real-time)
- [ ] **C3. Booking *Time-First* & Denah 2×6** (Pilih Tanggal, Jam, Durasi → buffer 30m → Denah 2×6 + tombol *"Pilihkan Slot Terdekat"*)
- [ ] **C4. Tiket Aktif, Relokasi Info & Bayar QRIS** (QR Gerbang, status argo/overstay, notif relokasi slot otomatis)

### Tahap D — Web Admin & Owner (Desktop)
- [ ] **D1. Login & Dashboard Monitoring Denah 2×6** (Filter Mall → Lantai → Zona)
- [ ] **D2. Master Data** (Lokasi, Area/Zona/Slot maks 12, Tarif per Lokasi, User, Kendaraan + Reset Plat)
- [ ] **D3. Master Jadwal Shift & Tutup Paksa Shift** (Admin & Owner)
- [ ] **D4. Rekap Owner Multi-Mall & Audit Shift** (Pisah Tunai vs QRIS, sorot merah selisih kas/absen darurat, Ekspor PDF/Excel)
- [ ] **D5. Log Aktivitas (Read-Only)** (Filter mal/tanggal/jenis + sorot merah anomali)
