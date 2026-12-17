# CPNS Journey

Aplikasi belajar CPNS: Study Planner, Bank Soal, Simulasi CAT, Hasil Ujian, Progress,
Target Formasi (Pusat & DKI), Checklist Dokumen, dan Pengaturan (ekspor Google Calendar).
Laravel 12 · Blade · Bootstrap 5 · MySQL.

## Setup (XAMPP / Windows)

1. Nyalakan **Apache + MySQL** di XAMPP. Buka phpMyAdmin → buat database `cpns_journey`
   (collation `utf8mb4_unicode_ci`).
2. Ekstrak paket ini **menimpa** folder proyek (`C:\xampp\htdocs\cpns-journey`).
   Hapus file lama yang sudah tidak dipakai: `resources/views/index.blade.php` dan
   `resources/views/welcome.blade.php`.
3. Edit `.env` (JANGAN ganti `APP_KEY`), ubah/tambah baris ini:
   ```
   APP_NAME="CPNS Journey"
   APP_LOCALE=id
   APP_TIMEZONE=Asia/Jakarta
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=cpns_journey
   DB_USERNAME=root
   DB_PASSWORD=
   ```
4. Di terminal pada folder proyek:
   ```
   php artisan config:clear
   php artisan migrate
   php artisan db:seed
   php artisan serve
   ```
5. Buka http://127.0.0.1:8000 → **Daftar** akun pertama. Jadwal lama tanpa pemilik otomatis
   diklaim akun pertama.

> Database lama `database/database.sqlite` tidak dipakai lagi setelah `.env` pindah ke MySQL.

## Menambah soal
- Bank Soal → **Tambah Soal** (satu per satu), atau **Impor CSV** (unduh template di dialog).
- Untuk TKP, kolom `answer` pada CSV berisi skor opsi A–E dipisah `|` (mis. `5|4|3|2|1`).
- `php artisan db:seed` aman diulang (tidak menggandakan soal bawaan).

## Pengaturan penting
`config/cat.php` berisi jumlah soal, durasi (100 menit), dan **passing grade** (TWK 65, TIU 80, TKP 166).
Nilai ini harus dicocokkan dengan pengumuman resmi seleksi tahun yang kamu ikuti.

## Tes
```
php artisan test
```
Test memakai SQLite in-memory, tidak menyentuh data MySQL-mu.
