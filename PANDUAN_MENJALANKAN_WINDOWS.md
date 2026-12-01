# Panduan Menjalankan CargoTrace di Windows (dari awal)

## Yang harus sudah terpasang
- **PHP 8.2 atau lebih baru** (paling mudah: XAMPP atau Laragon). Cek: `php -v`
- **Composer**. Cek: `composer -V`
- **MySQL 8** (sudah ada di XAMPP/Laragon)
- **Internet** (font, peta, chart, cuaca, dan kurs dimuat dari internet)

## Langkah
1. **Ekstrak** `cargotrace-uas-final.zip`. Hasilnya folder `cargotrace`.
2. Buka **terminal di dalam folder `cargotrace`** (di VS Code: File > Open Folder > pilih `cargotrace`, lalu Terminal > New Terminal).
   Pastikan prompt berakhir dengan `...\cargotrace>` dan file `artisan` serta `composer.json` ada di folder itu.
   Kalau ada folder `cargotrace` di dalam folder `cargotrace-uas-final`, jalankan `cd cargotrace` dulu.
3. `composer install`
4. `copy .env.example .env`
5. Nyalakan **MySQL** (XAMPP: tombol Start di baris MySQL). Buat database kosong bernama `cargotrace`
   (phpMyAdmin > New > `cargotrace`). Kalau root MySQL punya password, isi `DB_PASSWORD=` di `.env`.
6. `php artisan key:generate`
7. `php artisan migrate --seed`
8. `php artisan serve`  (biarkan terminal terbuka)
9. Buka **http://127.0.0.1:8000** di Chrome.

## Akun demo (password semuanya `password`)
| Peran | Email |
|---|---|
| Admin | admin@cargotrace.test |
| Operator | operator@cargotrace.test |
| Customer | customer@cargotrace.test |

## Menjalankan test
```
php artisan test
```

## Masalah umum
| Gejala | Solusi |
|---|---|
| `Composer could not find a composer.json` / `Could not open input file: artisan` | Kamu belum di folder yang benar. `cd cargotrace` (lihat langkah 2). |
| Halaman **500 Server Error** | Lihat pesan aslinya di file `storage\logs\laravel.log` (baris paling bawah). Penyebab tersering: `.env` belum dibuat (langkah 4), `php artisan key:generate` belum dijalankan (langkah 6), atau MySQL belum menyala / database belum dibuat. Setelah memperbaiki, jalankan `php artisan config:clear`. (Folder `storage` yang hilang sekarang dibuat otomatis oleh aplikasi.) |
| `could not find driver` / `Connection refused` | MySQL belum menyala, atau nama database/password di `.env` salah. Lalu `php artisan config:clear`. |
| Peta menampilkan tulisan **"API KEY REQUIRED"** | Itu sisa file `app.js` versi lama di cache Chrome. Tekan **Ctrl + Shift + R**, atau buka di jendela Incognito. Versi ini sudah memakai OpenStreetMap (gratis, tanpa API key) dan otomatis memuat ulang file JS/CSS yang baru. |
| Peta abu-abu / kosong | Laptop harus online. Coba pilih layer lain (ikon layer kanan atas): OpenStreetMap, Esri, atau Satellite. Kalau OpenStreetMap gagal dimuat, peta otomatis pindah ke layer Esri. |
| Tampilan tanpa warna / berantakan | Tailwind dimuat dari internet. Pastikan online, lalu Ctrl + Shift + R. |
| Cuaca atau kurs "unavailable" | API eksternal tidak terjangkau (offline/timeout). Web tetap jalan; coba lagi nanti. |
| Port 8000 dipakai | `php artisan serve --port=8001` lalu buka `127.0.0.1:8001`. |
| Habis ganti `.env` tapi tidak berpengaruh | `php artisan config:clear` |


## Update database lama
Versi ini menambah kolom `transport_mode` dan tabel `news_articles`. Cara paling mudah (data demo diganti baru):

    php artisan migrate:fresh --seed

Jika ingin mempertahankan data: `php artisan migrate` lalu `php artisan db:seed --class=NewsSeeder`.
