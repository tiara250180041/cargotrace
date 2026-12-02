# Panduan Menjalankan CargoTrace di Windows

## 1. Persyaratan Sistem

Sebelum menjalankan CargoTrace, pastikan laptop sudah memiliki:

- Windows 10 atau Windows 11.
- PHP versi 8.2 atau lebih baru.
- Composer.
- MySQL 8.
- Git.
- Koneksi internet.

XAMPP atau Laragon dapat digunakan untuk menyediakan PHP dan MySQL.

## 2. Persiapan Project

Buka Command Prompt atau terminal Visual Studio Code, kemudian jalankan perintah:

```bash
git clone https://github.com/tiara250180041/cargotrace.git
```

Masuk ke folder project:

```bash
cd cargotrace
```

Pastikan folder tersebut berisi file `artisan` dan `composer.json`.

## 3. Install Dependencies

Jalankan perintah berikut:

```bash
composer install
```

Tunggu hingga proses instalasi selesai.

## 4. Konfigurasi Environment

Buat file `.env` berdasarkan file contoh yang tersedia:

```bash
copy .env.example .env
```

File `.env` digunakan untuk menyimpan konfigurasi aplikasi dan database.

## 5. Membuat Database

1. Jalankan MySQL melalui XAMPP atau Laragon.
2. Buka phpMyAdmin melalui browser.
3. Buat database baru dengan nama `cargotrace`.
4. Buka file `.env` pada folder project.
5. Sesuaikan konfigurasi database berikut:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=cargotrace
DB_USERNAME=root
DB_PASSWORD=
```

Sesuaikan username dan password dengan konfigurasi MySQL pada laptop masing-masing.

## 6. Generate Application Key

Jalankan perintah:

```bash
php artisan key:generate
```

Perintah ini digunakan untuk membuat application key Laravel.

## 7. Menjalankan Migration dan Seeder

Jalankan:

```bash
php artisan migrate --seed
```

Perintah tersebut digunakan untuk membuat tabel database dan memasukkan data awal yang disediakan oleh project.

## 8. Menjalankan Aplikasi

Jalankan server Laravel menggunakan perintah:

```bash
php artisan serve
```

Jika berhasil, aplikasi dapat dibuka melalui browser dengan alamat:

http://127.0.0.1:8000

Pastikan terminal tetap berjalan selama aplikasi digunakan.

## 9. Akun Demo

CargoTrace menyediakan akun demo berikut:

| Role | Email |
|---|---|
| Administrator | admin@cargotrace.test |
| Logistics Operator | operator@cargotrace.test |
| Customer | customer@cargotrace.test |

Password untuk seluruh akun demo:

```text
password
```

Akun tersebut digunakan untuk demonstrasi dan pengujian aplikasi.

## 10. Menjalankan Automated Test

Untuk menjalankan pengujian aplikasi, gunakan perintah:

```bash
php artisan test
```

Pengujian dilakukan menggunakan PHPUnit dan Laravel Testing Framework.

## 11. Mengatasi Masalah Umum

**PHP tidak dikenali**

Pastikan PHP sudah terinstal dan lokasi folder PHP sudah ditambahkan ke Environment Variables (PATH) Windows.

**Composer tidak dikenali**

Pastikan Composer sudah terinstal dengan benar. Tutup dan buka kembali terminal setelah instalasi.

**Database connection error**

Pastikan MySQL sedang berjalan dan konfigurasi database pada file `.env` sudah sesuai.

**Application key belum tersedia**

Jalankan kembali:

```bash
php artisan key:generate
```

**Port 8000 sedang digunakan**

Jalankan Laravel menggunakan port lain:

```bash
php artisan serve --port=8001
```

Kemudian buka:

http://127.0.0.1:8001

## 12. Catatan Penting

- Jangan menghapus file penting seperti `.env.example`, `composer.json`, dan `composer.lock`.
- Jangan mengunggah file `.env` atau password database ke repository publik.
- Pastikan database sudah dibuat sebelum menjalankan migration.
- Jangan menjalankan perintah `php artisan migrate:fresh` pada database produksi karena perintah tersebut dapat menghapus tabel dan data yang ada.
- Pastikan seluruh dependencies sudah terinstal sebelum menjalankan aplikasi.

## 13. Informasi Project

**Nama Project:** CargoTrace — Global Shipment Visibility & Tracking Platform

**Framework:** Laravel 12

**Bahasa Pemrograman:** PHP

**Database:** MySQL

**Repository GitHub:** https://github.com/tiara250180041/cargotrace

**Live Application:** https://cargotrace-production-91013eb6.up.railway.app
