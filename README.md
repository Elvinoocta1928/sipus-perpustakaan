# SiPUS — Sistem Perpustakaan

Aplikasi manajemen perpustakaan berbasis PHP dan MySQL untuk pengelolaan katalog buku, anggota, peminjaman, permintaan, sirkulasi, dan denda.

## Struktur Folder

- `auth/` — login, registrasi, logout, dan proses autentikasi
- `admin/` — dashboard dan fitur petugas
- `member/` — fitur anggota
- `shared/` — katalog buku yang digunakan petugas dan anggota
- `config/` — koneksi database, helper, dan pemeriksaan akses
- `database/` — berkas SQL
- `docs/` — dokumentasi proyek
- `scripts/` — skrip utilitas
- `assets/` — berkas CSS

## Persyaratan

- XAMPP (Apache dan MySQL/MariaDB)
- PHP 8.2 atau lebih baru
- Database `db_perpustakaan`

## Menjalankan Lokal

1. Simpan proyek dalam `C:\xampp\htdocs\PerpustakaanElvino`.
2. Impor berkas SQL dari folder `database/` ke phpMyAdmin.
3. Sesuaikan konfigurasi database pada `config/koneksi.php` jika diperlukan.
4. Jalankan Apache dan MySQL melalui XAMPP.
5. Buka `http://localhost/PerpustakaanElvino/auth/login.php`.
