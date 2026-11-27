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
- **Warna Denah Slot 2×6 Sesuai Proposal (3 Warna Resmi — Adem & Jelas):** 🟢 Kosong (`#F0FDF4` + border `#4ADE80`), 🟠 Booking H-30m (`#FFF7ED` + border `#FB923C`), 🔴 Terisi (`#FEF2F2` + border `#F87171`), dan khusus Overstay di Admin/Petugas memakai merah tegas (`#FEE2E2` + border `2px #DC2626` + badge merah `Overstay`). Guest & Member hanya melihat 3 warna (tanpa label `Overstay` orang lain).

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

### A. Konsistensi Navbar & Header *(🟢 Selesai 27 Nov)*
- [x] **Pola navigasi seragam (Top Bar Horizontal `64px` tanpa Sidebar di 3 Role Web, patokan `A2a v2`):** Seluruh Web Desktop (`Role 1 Petugas POS`, `Role 4 Admin`, `Role 5 Owner`) kini seragam memakai **Top Bar horizontal `64px` tanpa Sidebar kiri** (kecuali `A0 Login` & `A1 Buka Shift` tetap layar penuh):
  - **Kiri:** Logo Konsep 1 (Ikon Pin Parkir `32×36` + wordmark `ParkSpot`) + Menu Horizontal underline `3px #1B365D`:
    - Role 1 Petugas (`A2a–A4 v2`): `Gerbang Masuk & Keluar` | `Denah Slot (2×6)` | `Tutup Shift`
    - Role 4 Admin (`D1–D4 v2`): `Denah Slot (2×6)` | `Master Data` | `Jadwal & Shift` | `Log Aktivitas` *(Sidebar kiri `220px` dihapus; switcher lokasi pindah rapi sejajar judul konten)*
    - Role 5 Owner (`E1–E2 v2`): `Rekap & Audit Shift` | `Jadwal & Tutup Shift` | `Log Aktivitas` *(Sidebar kiri `220px` dihapus)*
  - **Kanan:** Avatar bulat + Nama + Divider Vertikal `1×24` + `Keluar Akun` (`BS Budi Santoso`, `AS Admin Sistem`, `OW Owner`).
- [x] **Logo Konsep 1 seragam di seluruh 5 role:** Monogram `P` diganti menjadi **Logo Konsep 1** (Pin Parkir split `#1B365D`/`#2E5A88` + titik hijau `#16A34A`) di seluruh Web Desktop (`32×36`) dan Mobile (`26×28`, serta `36×40` di `C0 v2` Login).
- [x] **Top Bar & Baris Judul `E1 v2` & `E2 v2` (Owner):** Filter & ekspor `E1 v2` dipindah rapi ke baris judul; tombol `Ekspor PDF/Excel` & tanggal nyasar di `E2 v2` dihapus dan diganti Dropdown Lokasi + tombol `+ Tambah Jadwal`.
- [x] **Header Mobile Role 3 (`C1`, `C2`, `C4 v2`):** Pojok kanan atas diseragamkan menjadi **Avatar inisial (`AP`)** (`32×32`).

### B. Kejanggalan Logika / Alur *(🟢 Selesai 27 Nov)*
- [x] **`B2 v2` (Denah Panduan Guest):** Seluruh pelat nomor mobil pengunjung lain dan info/legenda overstay orang lain dihapus demi privasi; hanya tampil status slot + pelat tamu sendiri (`B 1945 KPS` di `A04 Anda`).
- [x] **`D4 v2` (Log Aktivitas Admin):** Dropdown lokasi bentrok dihapus (cukup 1 filter `Semua Lokasi` di baris filter) dan highlight biru tombol `Hanya Anomali (3)` dinonaktifkan menjadi netral saat semua 7 baris tampil.
- [x] **`A2b v2` (Gerbang Keluar Kasir):** Teks `[CETAK ULANG]` nyasar di bawah kertas struk transaksi keluar baru dihapus.

### C. Detail Mikro UI & Warna *(🟢 Selesai 27 Nov)*
- [x] **Garis divider `C1 v2`:** Garis bawah `Kendaraan Terdaftar` diubah dari hitam pekat `1.5px #18181B` menjadi abu tipis `1px #E4E4E7`.
- [x] **Sinkronisasi detail denah `A4 v2` vs `D1 v2`:** Keterangan slot `A05` di `A4 v2` disamakan menjadi `Relokasi dari A03`.
- [x] **`D2 v2` (Master Tarif):** Warna nominal kolom `Overstay / Jam` diubah dari merah `#DC2626` ke oranye gelap `#C2410C` agar tidak terbaca seperti error.
- [x] **`D3 v2` (Shift Admin):** Tombol `Tutup Paksa` di seluruh baris petugas aktif diseragamkan menjadi outline merah (`#DC2626`).
- [x] **Teks *wrap* patah tanggung:** `B1 v2` dirapikan menjadi `B1 · Zona A (Lobby)` & `Mobil · Rp 5.000/jam` (1 baris rapi) dan `C3 v2` `2 Jam · s.d. 15:00` terverifikasi rapi 1 baris.

### D. Audit Kesesuaian Proposal UKK Final *(🟢 Selesai 27 Nov)*
- [x] **Indikator 3 Warna Resmi Proposal (`A4`, `D1`, `B2`, `C3 v2`):** Seluruh slot `Terisi` dikembalikan dari abu-abu menjadi **Merah lembut** (`#FEF2F2` + border `#F87171`) sesuai `status_lampu: hijau | oranye | merah` di ERD & `UJI-03`; legenda `A4`/`D1` disederhanakan ke 3 warna (`Terisi (6 · 1 Overstay)`), dan label `Overstay` orang lain dihapus dari denah `C3 v2` Member.
- [x] **Hak Akses Tabel 3.2 Owner & Admin (`D1–D4`, `E1–E2 v2`):** Tab `Log Aktivitas` dihapus dari Top Bar Owner `E1–E2 v2` (khusus Admin); tombol `Unduh CSV` dihapus dari `D4 v2` (read-only murni); `D1 v2` ditambah tombol `Kelola Area & Slot`; `D2 v2` ditambah sub-tab `Area, Zona & Slot (Maks. 12)` dan `Pengguna, Role & Kartu NFC`; `D3 v2` ditambah sub-tab `Riwayat & Pemeriksaan Selisih Kas`.
- [x] **Logika Role 1 Petugas (`A0`, `A2b v2`):** Teks mall sebelum login di `A0 v2` diganti `Portal Staf · Admin, Petugas & Owner`; kolom `Nominal` dihapus dari tabel riwayat keluar `A2b v2` demi *Blind Cash Closing* (`UJI-14`); alur tombol `Pindai QR` + input pelat karcis hilang dirapikan (`UJI-19`).
- [x] **Field & Alur Mobile Guest/Member (`B1`, `C0`, `C1`, `C2`, `C4 v2`):** `B1 v2` ditambah nomor tiket `TRX-20261125-042`; `C0 v2` label jadi `Email atau Username`; `C1 v2` hapus nomor HP fiktif diganti `@andipratama` (`master_user.username`) + tombol `Ubah` kendaraan; `C2 v2` & `C4 v2` disinkronkan ke status **Sedang Parkir** pasca-relokasi gerbang `A03 → A05` lengkap dengan `Sisa Tagihan Berjalan Rp 5.000` & tombol **`Bayar Sisa via QRIS`**.
