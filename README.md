# SISRI — Sistem Pendaftaran Yudisium FT UTM

Aplikasi web pendaftaran yudisium digital Fakultas Teknik berbasis PHP natif + MySQL (tanpa dependensi Composer/npm).

## Prasyarat

- **PHP 8.1+** (disarankan PHP 8.2 / 8.3) dengan ekstensi `pdo_mysql`, `mbstring`, `fileinfo`, `session` aktif
- **MySQL 8.0+ / MariaDB**
- **Laragon** (disarankan di Windows) atau Apache/Nginx

## Cara Install (Setelah Clone)

1. **Clone repository** ke folder web server (misal `C:\laragon\www\`):
   ```bash
   git clone https://github.com/jaidan2212/Pendaftaran_Yudisium.git web_ppb
   ```
2. **Nyalakan Apache & MySQL** di Laragon (**Start All**).
3. **Impor database**:
   Impor file `database/yudisium.sql` melalui phpMyAdmin, HeidiSQL, atau terminal:
   ```bash
   mysql -u root < database/yudisium.sql
   ```
   Perintah ini otomatis membuat database `yudisium`, seluruh tabel, serta data & akun contoh.
4. **Sesuaikan konfigurasi database** di `config.php` bila host/user/password MySQL berbeda (default: `127.0.0.1`, user `root`, password kosong, database `yudisium`).
5. **Buka di browser**:
   - `http://localhost/web_ppb/` (Portal Mahasiswa)
   - `http://localhost/web_ppb/petugas.php` (Portal Petugas Unit & Admin)

## Akun Contoh (`SHOW_DEMO = true`)

Kata sandi semua akun contoh: `yudisium123`

- **Mahasiswa:** `240411100112`, `240411100123`, dll.
- **Unit TOEFL:** `toefl`
- **Perpustakaan:** `perpus`
- **Unit Bebas Tanggungan:** `tanggungan`
- **Admin Akademik:** `admin`
- **Bagian Data Wisudawan:** `wisuda`
- **Admin SISRI:** `sistem`

> Untuk penggunaan produksi, ubah `SHOW_DEMO` menjadi `false` di `config.php`, pindahkan `STORAGE_DIR` ke luar document root, dan ganti/hapus akun contoh.
