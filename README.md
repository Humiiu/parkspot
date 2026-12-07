# ParkSpot — Aplikasi Pengelolaan Parkir (UKK RPL Paket 2)

**Nama:** Jundi Faiq Mahbubillah (NIS. 24183041) | **Kelas:** XII RPL  
**Stack:** Laravel (Web) • Flutter (Mobile) • Firebase Realtime Database • Midtrans Sandbox (QRIS)

---

## Isi Folder
- `1_Web_Laravel/` — Source code Web (Admin, Petugas POS, Owner, Guest QR, & API Mobile)
- `2_Mobile_Flutter/` — Source code Mobile (khusus Member + mode NFC Reader Bridge)
- `3_APK_Android/` — File `ParkSpot_Mobile_Release.apk` siap install di Android
- `4_Database_Firebase/` — Backup database `parkspot_firebase_backup.json` (pengganti `.sql`) & `database.rules.json`

## Prasyarat
- PHP 8.2+ (XAMPP), Composer, Node.js 18+ & NPM, koneksi internet
- Flutter SDK 3.x *(opsional, hanya jika ingin build ulang source Mobile)*

---

## 1. Setup Database (Firebase Realtime Database)
1. Buka [Firebase Console](https://console.firebase.google.com/) → buat proyek → aktifkan **Realtime Database** (*asia-southeast1*).
2. Tab **Data** → klik titik tiga (`⋮`) kanan atas → **Import JSON** → pilih `4_Database_Firebase/parkspot_firebase_backup.json`.
3. Tab **Rules** → tempel isi `4_Database_Firebase/database.rules.json` → klik **Publish**.
4. Salin URL Realtime Database Anda untuk diisi ke `.env` Laravel di bawah.

---

## 2. Jalankan Aplikasi Web (Laravel)
```bash
cd 1_Web_Laravel
composer install
npm install && npm run build
copy .env.example .env
php artisan key:generate
```
Buka `.env`, lalu isi `FIREBASE_DATABASE_URL` (dari langkah 1) dan kunci **Midtrans Sandbox** (`MIDTRANS_SERVER_KEY`, `MIDTRANS_CLIENT_KEY`, `MIDTRANS_IS_PRODUCTION=false`).  
*(Jika kunci Midtrans belum diisi, pembayaran QRIS tetap bisa diuji lewat tombol fallback Sandbox.)*

Jalankan server:
```bash
php artisan serve --host=0.0.0.0 --port=8000
```
Buka di browser: **`http://127.0.0.1:8000`**

---

## 3. Jalankan Aplikasi Mobile (Android)
- **Cara cepat (APK):** Install `3_APK_Android/ParkSpot_Mobile_Release.apk` di HP Android. Pada layar **Sign In**, ketuk ikon pengaturan (pojok kanan atas) → isi **Server URL** dengan IP Wi-Fi PC (`http://<IP-PC>:8000`, atau `http://127.0.0.1:8000` jika pakai `adb reverse tcp:8000 tcp:8000`) → **Test** → **Save**.
- **Dari source Flutter:**
  ```bash
  cd 2_Mobile_Flutter
  flutter pub get
  flutter run --release
  ```

---

## 4. Akun Bawaan
| Peran | Username | Password | Catatan |
| :--- | :--- | :--- | :--- |
| **Admin** | `admin` | `admin123` | Login Web |
| **Owner** | `owner` | `owner123` | Login Web |
| **Petugas** | `petugas` | `petugas123` | Login Web POS (UID NFC terdaftar: `44419DAB`) |
| **Member** | *(daftar baru)* | *(min. 6 karakter)* | Daftar via tab **Create Account** di aplikasi Mobile |

> **Tips NFC Reader Bridge:** Di halaman **Sign In** aplikasi Mobile, ketuk logo **ParkSpot 5×** untuk menjadikan HP NFC sebagai pembaca kartu langsung ke Web POS/Admin.
