

# PANDUAN MENJALANKAN CARGOTRACE DI WINDOWS

## 1. Persyaratan Sistem

Sebelum menjalankan aplikasi CargoTrace, pastikan perangkat sudah memiliki:

- Windows 10 atau Windows 11.
- PHP versi 8.2 atau lebih baru (PHP 8.3 direkomendasikan).
- Composer.
- MySQL 8.
- Git.
- Koneksi internet.
- XAMPP atau Laragon untuk menjalankan MySQL.

## 2. Clone Repository

Buka CMD atau Terminal, kemudian jalankan perintah:

```bash
git clone https://github.com/tiara250180041/cargotrace.git
```

Masuk ke folder project:

```bash
cd cargotrace
```

## 3. Install Dependencies

Jalankan perintah berikut untuk menginstal seluruh kebutuhan Laravel:

```bash
composer install
```

Tunggu sampai proses instalasi selesai.

## 4. Membuat File Environment

Salin file `.env.example` menjadi `.env` menggunakan perintah:

```bash
copy .env.example .env
```

## 5. Membuat Database

1. Jalankan MySQL melalui XAMPP atau Laragon.
2. Buka phpMyAdmin.
3. Buat database baru dengan nama:

```text
cargotrace
```

4. Buka file `.env` pada folder project.
5. Sesuaikan konfigurasi database:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=cargotrace
DB_USERNAME=root
DB_PASSWORD=
```

Sesuaikan username dan password apabila konfigurasi MySQL pada perangkat berbeda.

## 6. Generate Application Key

Jalankan perintah:

```bash
php artisan key:generate
```

Perintah ini digunakan untuk membuat application key Laravel.

## 7. Menjalankan Migration dan Seeder

Jalankan perintah:

```bash
php artisan migrate --seed
```

Perintah tersebut digunakan untuk membuat tabel database sekaligus mengisi data awal dan akun demo.

## 8. Menjalankan Aplikasi

Jalankan server Laravel menggunakan:

```bash
php artisan serve
```

Setelah berhasil, buka browser dan akses:

```text
http://127.0.0.1:8000
```

Aplikasi CargoTrace dapat digunakan melalui browser.

## 9. Akun Demo

Berikut akun demo yang tersedia setelah menjalankan seeder:

| Role | Email | Password |
|---|---|---|
| Administrator | admin@cargotrace.test | password |
| Operator 1 | operator@cargotrace.test | password |
| Operator 2 | operator2@cargotrace.test | password |
| Customer 1 | customer@cargotrace.test | password |
| Customer 2 | dewi@cargotrace.test | password |
| Customer 3 | eko@cargotrace.test | password |
| Customer 4 | fiona@cargotrace.test | password |

Akun demo digunakan untuk mencoba fitur aplikasi berdasarkan hak akses masing-masing role.

## 10. Menjalankan Automated Tests

Untuk menjalankan pengujian aplikasi, gunakan perintah:

```bash
php artisan test
```

Perintah tersebut digunakan untuk menjalankan pengujian otomatis yang tersedia pada folder `tests`.

## 11. Troubleshooting

**A. Composer tidak dikenali**

Pastikan Composer sudah terinstal dan sudah ditambahkan ke PATH Windows.

**B. PHP tidak dikenali**

Pastikan PHP sudah terinstal dan folder PHP sudah ditambahkan ke PATH Windows.

**C. Database connection error**

Periksa apakah MySQL sudah berjalan dan konfigurasi database pada file `.env` sudah benar.

**D. Application key belum tersedia**

Jalankan kembali perintah:

```bash
php artisan key:generate
```

**E. Dependencies belum tersedia**

Jalankan kembali:

```bash
composer install
```

**F. Database belum memiliki tabel**

Jalankan:

```bash
php artisan migrate --seed
```

## 12. Catatan Penting

- Jangan mengunggah file `.env` ke GitHub karena berisi konfigurasi lingkungan aplikasi.
- Gunakan file `.env.example` sebagai contoh konfigurasi.
- Jangan menjalankan perintah `php artisan migrate:fresh` pada database produksi karena perintah tersebut dapat menghapus tabel dan data.
- Pastikan konfigurasi database sesuai dengan perangkat yang digunakan.

## 13. Informasi Project

- Nama Project: CargoTrace
- Framework: Laravel 12
- Bahasa Pemrograman: PHP
- Database: MySQL
- Repository: https://github.com/tiara250180041/cargotrace
- Deployment: https://cargotrace-production-91013eb6.up.railway.app

