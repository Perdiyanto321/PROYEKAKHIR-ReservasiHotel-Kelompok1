# Svara Hotel & Suites — Sistem Manajemen Reservasi Hotel dan Kamar

Aplikasi web manajemen operasional hotel dan reservasi kamar berbasis jadwal menggunakan **Laravel 13**, **Spatie Laravel Permission**, **Laravel Sanctum**, **Tailwind CSS**, **Alpine.js / Vue**, dan **MySQL / PostgreSQL**.

> **Catatan Deployment & Simulasi**: Proyek ini disusun untuk memenuhi Tugas Akhir Pemrograman Berbasis Web Lanjut (Modul 1–7) pada repository **`PROYEKAKHIR-ReservasiHotel-Kelompok1`**. Seluruh proses pembayaran dan pencetakan *invoice* pada aplikasi bersifat simulasi untuk kebutuhan pengujian sistem.

---

## Tautan Repository & Live Deploy

- **Repository GitHub**: https://github.com/Perdiyanto321/PROYEKAKHIR-ReservasiHotel-Kelompok1
- **Live Hosting / Deploy**: https://proyekakhir-reservasi-hotel-kelompo.vercel.app/

---

## Akun Demo (3 Role)

Gunakan akun berikut untuk menguji pembagian hak akses pada aplikasi lokal maupun *live deploy*:

| Role | Email / Username | Password | Ringkasan Hak Akses |
| :--- | :--- | :--- | :--- |
| **Admin** | `admin@svara.test` | `password` | Kelola tipe kamar, unit kamar, fasilitas, pengguna & role, reservasi, serta laporan operasional. |
| **Resepsionis** | `resepsionis@svara.test` | `password` | Verifikasi reservasi, proses *check-in* / *check-out*, pemantauan unit kamar, dan laporan. |
| **Tamu** | `tamu3@svara.test` | `password` | Jelajahi katalog kamar, buat reservasi mandiri, pantau riwayat inap, dan cetak *invoice*. |

---

## Alur Aplikasi & Fitur Utama per Role

### Alur Singkat Sistem
1. **Eksplorasi & Pemesanan (Tamu)**: Pengunjung menjelajahi katalog tipe kamar dan tarif di halaman publik (`/explore`), melakukan registrasi/login, lalu mengajukan reservasi dengan memilih kamar dan tanggal menginap.
2. **Verifikasi & Operasional Front Desk (Resepsionis & Admin)**: Staf memverifikasi reservasi masuk (`pending` -> `confirmed`), memproses kedatangan tamu (`checked_in`) yang otomatis mengubah status unit kamar menjadi **Terisi**, serta memproses kepulangan (`checked_out`) yang otomatis mengembalikan status kamar menjadi **Tersedia**.
3. **Monitoring & Pelaporan (Admin & Resepsionis)**: Staf memantau tingkat okupansi, diagram komposisi status kamar secara interaktif di dashboard, serta mengunduh laporan operasional dan pendapatan.

### Detail Fitur per Role

1. **Admin**
   - Dashboard ringkasan operasional (tingkat okupansi, kamar tersedia, jadwal *check-in* hari ini, total pendapatan, dan diagram status kamar interaktif)
   - CRUD **Tipe Kamar & Tarif** (foto kamar, kapasitas, tarif per malam, deskripsi)
   - CRUD **Unit & Status Kamar** (nomor kamar, lantai, status `tersedia`, `terisi`, `maintenance`)
   - CRUD **Master Fasilitas** kamar & hotel
   - **Manajemen Pengguna** (tambah akun, penetapan role `admin`, `resepsionis`, `tamu`, hapus akun)
   - Akses penuh **Data Reservasi** dan **Laporan Operasional**
2. **Resepsionis**
   - Dashboard operasional harian & pemantauan komposisi status unit kamar
   - Pengelolaan **Data Reservasi** (konfirmasi pesanan, proses *check-in*, proses *check-out*, dan pembatalan)
   - Pembaruan status kesiapan **Unit & Status Kamar** (sinkronisasi otomatis saat *check-in* dan *check-out*)
   - Akses **Laporan Operasional** harian/periode
3. **Tamu**
   - Landing page & halaman **Katalog Kamar** (`/explore`) dengan informasi fasilitas dan tarif
   - Dashboard pribadi (ringkasan reservasi aktif, jadwal menginap terdekat, dan riwayat kunjungan)
   - Pembuatan reservasi mandiri dengan validasi ketersediaan tanggal otomatis
   - Pelacakan status reservasi dan cetak bukti pemesanan (**Invoice**)

---

## Cara Install & Menjalankan di Windows (Laragon + PowerShell / Git Bash)

Pastikan **PHP `>= 8.3`**, **Composer**, **Node.js & NPM**, serta layanan **MySQL/MariaDB** sudah terpasang dan aktif.

```powershell
# 1. Clone repository dan masuk ke folder proyek
git clone [https://github.com/Perdiyanto321/PROYEKAKHIR-ReservasiHotel-Kelompok1.git](https://github.com/Perdiyanto321/PROYEKAKHIR-ReservasiHotel-Kelompok1.git)
cd PROYEKAKHIR-ReservasiHotel-Kelompok1

# 2. Install dependensi PHP
composer install

# 3. Salin file environment
copy .env.example .env

# 4. Generate application key
php artisan key:generate

# 5. Sesuaikan konfigurasi DB_DATABASE, DB_USERNAME, dan DB_PASSWORD di file .env,
#    lalu jalankan migrasi dan seeder
php artisan migrate --seed

# 6. Buat symlink storage publik untuk foto tipe kamar dan aset unggahan
php artisan storage:link

# 7. Install dependensi frontend
npm.cmd install

# 8. Build aset frontend (atau gunakan npm.cmd run dev saat development)
npm.cmd run build
