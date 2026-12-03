# Aplikasi Buku Tamu Digital (Laravel 12 + MySQL)

Aplikasi **Buku Tamu Digital** modern dan responsif berbasis **Laravel 12**, **Blade**, **Tailwind CSS v4**, **Chart.js**, dan **MySQL/MariaDB**.

## Fitur Utama
- **Halaman Publik (`/`)**: Profil instansi, tombol **Isi Buku Tamu**, dan modal **Scan QR Code**.
- **Formulir Buku Tamu (`/buku-tamu`)**: Validasi Form Request (Bahasa Indonesia), tanda tangan digital via HTML5 Canvas (mendukung mouse & touchscreen), penyimpanan gambar tanda tangan di Laravel Storage, nomor kunjungan otomatis (`BT-YYYY-00001`), dan halaman konfirmasi (`/buku-tamu/sukses`).
- **Autentikasi Admin (`/login`)**: Login menggunakan Email atau Username, Remember Me, dan perlindungan middleware (`auth` + `admin.active`).
- **Dashboard Admin (`/admin/dashboard`)**: Kartu statistik, grafik kunjungan harian & bulanan, serta tabel 5 kunjungan terbaru.
- **Data Tamu (`/admin/tamu`)**: CRUD lengkap, detail riwayat kunjungan tamu, pencarian, pagination, dan modal konfirmasi hapus.
- **Data Kunjungan (`/admin/kunjungan`)**: Pencarian, filter tanggal/instansi/tujuan/status, ubah status (`Menunggu`, `Sedang Berkunjung`, `Selesai`), detail kunjungan, dan cetak bukti kunjungan.
- **Laporan (`/admin/laporan`)**: Filter hari ini, minggu ini, bulan ini, tahun ini, atau rentang tanggal kustom; lengkap dengan **Cetak Laporan**, **Export PDF**, dan **Export Excel (.xlsx)**.
- **Manajemen Admin (`/admin/users`)**: CRUD akun admin, ganti password (hashed), dan aktif/nonaktifkan akun.
- **Pengaturan Instansi & QR Code (`/admin/pengaturan`)**: Upload logo instansi ke Laravel Storage, serta preview, download (SVG/PNG), dan cetak QR Code yang mengarah ke `/buku-tamu`.

## Package Tambahan yang Digunakan
- `barryvdh/laravel-dompdf` — Export laporan ke format PDF.
- `bacon/bacon-qr-code` — Pembuatan QR Code SVG tanpa ketergantungan ekstensi `ext-gd`/`imagick`.
- `shuchkin/simplexlsxgen` — Export laporan ke format Excel (`.xlsx`) secara native.
- `chart.js` (npm) — Grafik interaktif pada dashboard dan laporan.

## Cara Instalasi & Menjalankan

1. **Install dependensi PHP:**
   ```bash
   composer install
   ```

2. **Konfigurasi file `.env`:**
   Salin `.env.example` menjadi `.env` (jika belum ada), lalu sesuaikan konfigurasi MySQL:
   ```env
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=buku_tamu_digital
   DB_USERNAME=root
   DB_PASSWORD=
   ```
   Generate application key jika masih kosong:
   ```bash
   php artisan key:generate
   ```

3. **Buat database MySQL:**
   Jalankan MySQL (misal via XAMPP), lalu buat database bernama `buku_tamu_digital`:
   ```sql
   CREATE DATABASE buku_tamu_digital CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   ```

4. **Jalankan migrasi database:**
   ```bash
   php artisan migrate
   ```

5. **Jalankan seeder:**
   ```bash
   php artisan db:seed
   ```

6. **Install dependensi frontend:**
   ```bash
   npm install
   ```
   *(Catatan Windows jika PowerShell memblokir `npm.ps1`: gunakan `npm.cmd install`)*

7. **Build asset Vite:**
   ```bash
   npm run build
   ```

8. **Buat symbolic link storage:**
   ```bash
   php artisan storage:link
   ```

9. **Jalankan server pengembangan:**
   ```bash
   php artisan serve
   ```
   Akses aplikasi di `http://127.0.0.1:8000`.

## Akun Admin Default (Development)
- **Email:** `admin@example.com` (atau Username: `admin`)
- **Password:** `password`

> **Penting:** Segera ubah email dan password akun default ini sebelum menjalankan aplikasi di lingkungan production!
