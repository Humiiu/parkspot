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

## 2. Token Desain (*Design System Lock*)

### A. Palet Warna Resmi
- **Brand Primary**:
  - Deep Indigo (Teks utama / Header / `Park`): `#16327A`
  - Primary Blue (Tombol aksi utama / `Spot`): `#1E64EC`
  - Soft Blue Tint (Hover / Highlight ringan): `#EFF6FF`
- **Netral (Clean Modern Light)**:
  - Canvas Background: `#F8FAFC`
  - Card Surface: `#FFFFFF`
  - Border Halus: `#E2E8F0`
  - Text Primary: `#0F172A`
  - Text Secondary / Muted: `#64748B`
- **Warna Status Wajib (Seragam di Web, Mobile, & Guest)**:
  - 🟢 **Hijau (`#16A34A` / bg `#DCFCE7`)**: Slot Kosong / Status Lunas / Shift Aktif
  - 🟠 **Oranye (`#F59E0B` / bg `#FEF3C7`)**: Slot *Booking* Aktif (H-30 menit) / Peringatan Selisih Jam
  - 🔴 **Merah (`#DC2626` / bg `#FEE2E2`)**: Slot Terisi / *Overstay* / Selisih Kas / Absen Darurat / Tutup Paksa Shift

### B. Tipografi & Bentuk
- **Font UI**: `Plus Jakarta Sans` atau `Inter` (Web & Flutter).
- **Font Angka / Pelat / Struk**: `JetBrains Mono` / `Consolas` (*tabular-nums* agar nominal Rupiah & pelat nomor sejajar).
- **Radius**: Kartu `12px` (`rounded-xl`), Tombol & Input `8px` (`rounded-lg`), Badge/Pill `9999px` (`rounded-full`).

### C. Komponen Wajib Lintas Platform
1. **Grid Denah Parkir Statis 2×6 (Maksimal 12 Slot/Zona)**:
   - Setiap kartu slot menampilkan: Kode Slot (`A01`–`A12`), titik/bar warna status (🟢/🟠/🔴), dan pelat nomor (untuk Admin/Petugas) atau status singkat (untuk Member/Guest).
2. **Pratinjau Struk 58mm + Tombol *Dual-Action***:
   - Lebar sempit realistis bergaya kertas struk + tombol **"Cetak Struk (58mm)"** dan **"Unduh PDF"** (serta cap `[CETAK ULANG]` untuk cetak ulang).
3. **Indikator Lokasi/Cabang (Multi-Mall)**:
   - Terkunci (*read-only badge*) pada akun Petugas; bisa diganti (*dropdown switcher*) pada Admin/Owner; berbentuk kartu pilihan mall pada Member.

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
