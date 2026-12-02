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
| Logistics Operator | operator
