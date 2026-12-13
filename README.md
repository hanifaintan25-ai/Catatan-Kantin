# Catatan Kantin

Aplikasi pencatatan keuangan harian dan bulanan untuk kantin berbasis Laravel.

# Fitur Utama
- Dashboard Ringkasan pemasukan, pengeluaran, laba bersih, grafik arus kas, dan progres target.
- Transaksi: Pencatatan pemasukan (tanpa kategori) dan pengeluaran (wajib pilih 1 dari 4 kategori), dilengkapi filter per bulan maupun semua periode.
- Target Keuntungan: Pengaturan target laba bulanan dan harian.
- Laporan Keuangan: Rekapitulasi periode dan export laporan ke PDF.

## Kebutuhan Sistem
- PHP >= 8.2
- Composer
- MySQL / MariaDB (Laragon, XAMPP, dll.)
- Koneksi internet (untuk memuat Chart.js dari CDN)

## Cara Menjalankan di Laptop

1. Buka terminal di dalam folder proyek ini, lalu install dependency PHP:
   composer install

2. Ganti nama file `.env.example` menjadi `.env`, lalu buat application key:
   php artisan key:generate

3. Buat database kosong di MySQL (misalnya `catatan_kantin`), lalu buka file `.env` dan sesuaikan isinya:
   APP_LOCALE=id
   APP_TIMEZONE=Asia/Makassar

   KANTIN_NAME="NamaKantinKalian"

   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=catatan_kantin
   DB_USERNAME=root
   DB_PASSWORD=

4. Jalankan migrasi:
   php artisan migrate

5. Jalankan server:
   php artisan serve

   Setelah itu buka di browser.