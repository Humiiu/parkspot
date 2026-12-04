# ParkSpot — Sistem Pengelolaan Parkir Terpadu (Web & Mobile)

**Uji Kompetensi Keahlian (UKK) SMK Rekayasa Perangkat Lunak — Paket 2**  
- **Nama:** Jundi Faiq Mahbubillah (NIS. 24183041)  
- **Kelas:** XII RPL  
- **Produk:** ParkSpot (Web Laravel + Tailwind CSS, Mobile Flutter, Basis Data Firebase Realtime Database, Pembayaran QRIS Midtrans Sandbox)

---

## 1. Ringkasan Fitur & Peran Pengguna

ParkSpot menyatukan pengelolaan parkir lintas cabang mal dalam satu sistem Web dan Mobile tanpa memerlukan sensor fisik di setiap slot:

| Peran | Platform | Fitur Utama |
| :--- | :--- | :--- |
| **Admin** | Web Laravel | Pemantauan denah 2×6 (maks. 12 slot/zona, 3 warna: Hijau/Oranye/Merah), kelola Multi-Mall, area/zona/slot, tarif, data kendaraan & reset pelat, akun & kartu NFC, jadwal shift, serta Log Aktivitas (*read-only*). |
| **Petugas** | Web Laravel (POS) | Buka/tutup shift kasir (tap kartu NFC atau kata sandi darurat), pencatatan masuk & alokasi slot terdekat otomatis, pindai QR booking Member, cetak/unduh karcis & struk thermal 58mm, transaksi keluar (tunai/QRIS), dan setoran kas tutup shift (*blind cash closing*). |
| **Owner** | Web Laravel | Rekap pendapatan lintas cabang mal (terpisah Tunai vs QRIS), filter rentang tanggal, audit selisih kas & absen darurat, kelola jadwal & tutup paksa shift, serta ekspor laporan ke **PDF** dan **Excel (.xlsx)**. |
| **Member** | Mobile Flutter | Registrasi/login khusus Member, pilih cabang mal (*Multi-Mall*), kelola kendaraan & berbagi 1 kendaraan hingga 2 akun via **Kode Keluarga** 6 karakter, pemesanan slot dengan jeda pengaman 30 menit & denah 2×6 langsung (*real-time*), tiket QR aktif, serta bayar QRIS. |
| **Pengunjung Tamu (Guest)** | Web Mobile (Tanpa Login) | Pindai QR pada karcis masuk 58mm untuk melihat karcis digital, argo berjalan, panduan denah 2×6, dan bayar QRIS langsung dari browser ponsel. |

---

## 2. Struktur Folder Pengumpulan (`PROJEK`)

Agar ukuran berkas ringan dan tertata rapi (tanpa menyertakan folder dependensi/build seperti `vendor/`, `node_modules/`, dan `build/`), proyek dipisahkan menjadi 4 bagian:

```text
PROJEK/
├── README.md                           # Panduan instalasi dan penggunaan dari awal
├── 1_Web_Laravel/                      # Source code Web Laravel + Tailwind CSS + API v2 Mobile
├── 2_Mobile_Flutter/                   # Source code Aplikasi Mobile Flutter (Member)
├── 3_APK_Android/
│   └── ParkSpot_Mobile_Release.apk     # File APK Android siap pasang (release build)
└── 4_Database_Firebase/
    ├── parkspot_firebase_backup.json   # Backup data Firebase Realtime Database (pengganti .sql)
    ├── database.rules.json             # Aturan akses & indeks (.indexOn) Firebase RTDB
    └── firebase.json                   # Konfigurasi proyek Firebase
```

> **Catatan:** Jika Anda membuka dari repositori Git langsung, folder `1_Web_Laravel` berada di `parkspot_web/`, `2_Mobile_Flutter` di `parkspot_mobile/`, dan file konfigurasi Firebase (`database.rules.json`, `firebase.json`) di root repositori.

---

## 3. Prasyarat Perangkat Lunak

Pastikan perangkat lunak berikut sudah terpasang di komputer:
1. **PHP 8.2 atau lebih baru** (misalnya melalui XAMPP) dengan ekstensi standar aktif (`curl`, `mbstring`, `openssl`, `fileinfo`, `zip`).
2. **Composer** (manajer paket PHP).
3. **Node.js 18+ & NPM** (untuk mengompilasi aset CSS/JS Vite + Tailwind).
4. **Koneksi Internet** (untuk mengakses Firebase Realtime Database dan Midtrans Sandbox).
5. **Flutter SDK 3.x & Android SDK** *(opsional — hanya diperlukan jika ingin menjalankan/build ulang dari source code Flutter; jika hanya ingin mencoba aplikasi Mobile di HP Android, cukup pasang `3_APK_Android/ParkSpot_Mobile_Release.apk`)*.

---

## 4. Setup Database Firebase (Pengganti File `.sql`)

Berbeda dengan MySQL yang menggunakan berkas `.sql`, **Firebase Realtime Database (NoSQL)** menyimpan seluruh data dalam struktur pohon JSON yang terdiri dari **12 entitas standar** (`master_lokasi`, `master_user`, `master_area_parkir`, `master_zona_parkir`, `master_slot_parkir`, `master_tarif`, `master_kendaraan`, `master_user_kendaraan`, `master_jadwal_shift`, `trx_shift_petugas`, `trx_parkir`, `log_aktivitas`, ditambah indeks `idx_email` & `idx_active_plate`).

### Opsi A — Langsung Menggunakan Database Proyek Aktif (Paling Cepat)
Jika Anda memakai konfigurasi `FIREBASE_DATABASE_URL` yang sudah ada di file `.env` pada folder `1_Web_Laravel`, database sudah siap pakai dan Anda bisa langsung melompat ke **Bagian 5**.

### Opsi B — Impor ke Proyek Firebase Baru
1. Buka [Firebase Console](https://console.firebase.google.com/) dan buat proyek baru.
2. Buka menu **Build → Realtime Database → Create Database** (pilih lokasi *Singapore / asia-southeast1*).
3. **Impor Data (pengganti impor `.sql`):**
   - Di tab **Data**, klik ikon **titik tiga (`⋮`)** di pojok kanan atas area data → pilih **Import JSON**.
   - Pilih file `4_Database_Firebase/parkspot_firebase_backup.json` lalu klik **Import**.
   - *(Cara alternatif lewat terminal Laravel setelah Tahap 5: jalankan `php artisan parkspot:seed-firebase`.)*
4. **Terapkan Rules & Indeks:**
   - Buka tab **Rules**, ganti seluruh isinya dengan isi file `4_Database_Firebase/database.rules.json`, lalu klik **Publish**.
5. Salin URL Realtime Database baru Anda (contoh: `https://nama-proyek-default-rtdb.asia-southeast1.firebasedatabase.app/`) ke variabel `FIREBASE_DATABASE_URL` di file `.env` Laravel.

---

## 5. Setup & Menjalankan Aplikasi Web (Laravel)

Buka terminal (PowerShell / Command Prompt) dan arahkan ke folder `1_Web_Laravel` (atau `parkspot_web`):

### Langkah 1 — Install Dependensi PHP & Frontend
```bash
cd 1_Web_Laravel
composer install
npm install
npm run build
```

### Langkah 2 — Cek File `.env`
File `.env` **tetap dibutuhkan oleh Laravel** meskipun database memakai Firebase, karena menyimpan kunci enkripsi sesi (`APP_KEY`), alamat URL Firebase (`FIREBASE_DATABASE_URL`), dan kunci simulasi pembayaran **Midtrans Sandbox**.
- Jika file `.env` belum ada, salin dari template:
  ```bash
  copy .env.example .env
  php artisan key:generate
  ```
- Pastikan konfigurasi berikut terisi di `.env`:
  ```env
  SESSION_DRIVER=file
  CACHE_STORE=file
  FIREBASE_DATABASE_URL=https://parkspot-f925f-default-rtdb.asia-southeast1.firebasedatabase.app/
  MIDTRANS_SERVER_KEY=<server-key-sandbox-anda>
  MIDTRANS_CLIENT_KEY=<client-key-sandbox-anda>
  MIDTRANS_MERCHANT_ID=<merchant-id-sandbox-anda>
  MIDTRANS_IS_PRODUCTION=false
  ```
  *(Di paket folder `1_Web_Laravel`, file `.env` dengan kredensial Midtrans Sandbox sudah disertakan agar penguji bisa langsung menjalankan aplikasi.)*

### Langkah 3 — Jalankan Server Lokal Laravel
- **Jika hanya dibuka di PC/laptop** (atau HP disambungkan lewat kabel USB / Wireless ADB dengan `adb reverse`):
  ```bash
  php artisan serve --host=127.0.0.1 --port=8000
  ```
- **Jika ingin diakses sekaligus oleh HP Android melalui jaringan Wi-Fi yang sama (tanpa kabel):**
  ```bash
  php artisan serve --host=0.0.0.0 --port=8000
  ```
Buka browser dan kunjungi **`http://127.0.0.1:8000`**.

---

## 6. Setup & Menjalankan Aplikasi Mobile (Android / Flutter)

### Cara 1 — Langsung Pasang File APK (Direkomendasikan untuk Pengujian Cepat)
1. Salin dan pasang file **`3_APK_Android/ParkSpot_Mobile_Release.apk`** di HP Android.
2. Pastikan server Web Laravel pada Bagian 5 sudah berjalan.
3. Hubungkan HP ke server Laravel dengan salah satu metode berikut:
   - **Lewat Wi-Fi yang sama (tanpa kabel):**
     1. Jalankan server Laravel dengan `--host=0.0.0.0 --port=8000`.
     2. Cek IPv4 lokal PC Anda dengan perintah `ipconfig` (contoh: `192.168.0.104`).
     3. Di layar **Sign In** aplikasi ParkSpot HP, ketuk ikon **Pengaturan (pojok kanan atas)** → isi **Server URL** dengan `http://192.168.0.104:8000` → ketuk **Test** → **Save**.
   - **Lewat Kabel USB atau Wireless Debugging (`adb`):**
     1. Jalankan di PC: `adb reverse tcp:8000 tcp:8000`.
     2. Biarkan **Server URL** di aplikasi pada nilai bawaan `http://127.0.0.1:8000`.

### Cara 2 — Menjalankan / Build Ulang dari Source Code Flutter (`2_Mobile_Flutter`)
```bash
cd 2_Mobile_Flutter
flutter pub get
flutter run --release
```
Untuk membangun ulang file APK release ARM64:
```bash
flutter build apk --release --target-platform android-arm64
```
Hasil APK akan tersimpan di `build/app/outputs/flutter-apk/app-release.apk`.

---

## 7. Daftar Akun Bawaan & Panduan Uji Singkat

| Peran | Username | Password | Keterangan |
| :--- | :--- | :--- | :--- |
| **Admin** | `admin` | `admin123` | Login di Web (`http://127.0.0.1:8000/login`) |
| **Owner** | `owner` | `owner123` | Login di Web (`http://127.0.0.1:8000/login`) |
| **Petugas** | `petugas` | `petugas123` | Login di Web POS — cabang *Bintaro Jaya Xchange Mall* (UID kartu NFC bawaan: `44419DAB`) |
| **Member** | *(daftar baru)* | *(bebas, min. 6 karakter)* | Daftar lewat tab **Create Account** di aplikasi Mobile Flutter |

### Alur Uji Singkat
1. **Admin** login di Web → buka menu **Shifts** → buat jadwal shift hari ini untuk `Petugas Pos 1` (jika belum ada).
2. **Petugas** login di Web → buka shift menggunakan tap kartu NFC (`44419DAB`) atau tab **Emergency Password** (isi kata sandi petugas + alasan darurat).
3. **Gate In & Guest QR:** Di **Gate POS → Gate In**, masukkan pelat nomor kendaraan (misal `B 1234 ABC`) → sistem menempatkan slot kosong terdekat otomatis dan menampilkan pratinjau karcis 58mm beserta QR yang bisa dipindai/dibuka sebagai **Pengunjung Tamu**.
4. **Member Mobile:** Daftar akun di aplikasi Mobile → tambah kendaraan di tab **Vehicles** (otomatis mendapat **Kode Keluarga** 6 karakter) → pilih cabang mal di tab **Home** → booking slot di denah **2×6** → lihat tiket QR & simulasi pembayaran **QRIS** di tab **Ticket**.
5. **Mode NFC Reader Bridge (Opsional):** Pada halaman **Sign In** aplikasi Mobile, ketuk logo **ParkSpot 5 kali berturut-turut** untuk mengubah HP berfitur NFC menjadi pembaca kartu NFC langsung ke Web POS/Admin tanpa alat tambahan.
6. **Pengujian Otomatis (PHPUnit):** Jalankan `php artisan test` di folder Web untuk menjalankan uji integrasi Web & Mobile API v2 (bersifat *non-destructive*, tidak mereset data akun maupun kartu NFC).
