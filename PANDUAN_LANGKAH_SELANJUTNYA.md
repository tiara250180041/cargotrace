# Panduan Lanjutan (Bahasa Indonesia)

File ini untuk kamu, bukan untuk dosen. Hapus dari repo kalau tidak mau ikut dikumpulkan.

## 1. Status proyek

| Kebutuhan brief | Status |
|---|---|
| Laravel + MySQL + migration + seeder (9 tabel sesuai ERD brief) | Ada |
| Role admin / operator / customer, otorisasi di server (middleware + policy) | Ada |
| Shipment lifecycle + validasi status transition di backend | Ada |
| Tracking event (append-only), timeline, current location | Ada |
| ETA / delay rule + threshold configurable + alasan & nilai | Ada |
| Exception management (6 jenis, severity, OPEN/INVESTIGATING/RESOLVED) | Ada |
| Peta Leaflet + OpenStreetMap + attribution | Ada |
| External API: geocoding (Nominatim) + weather (Open-Meteo), handle timeout/error/kosong | Ada |
| Dashboard dari database, chart, search/filter/sort/pagination server-side | Ada |
| Notifikasi in-app + audit log | Ada |
| REST API semua endpoint wajib + Sanctum + Postman collection | Ada |
| Automated test (unit + feature) + cara menjalankan di README | Ada |
| README Inggris, ERD, data dictionary, arsitektur, atribusi, limitations | Ada |
| Docker, GitHub Actions CI | Ada |
| Halaman Reports milikmu | Sudah jadi dinamis (dari DB) + export CSV |

## 2. Yang HARUS kamu kerjakan sendiri (tidak bisa dilakukan dari sini)

1. **Jalankan `php artisan test` di komputermu** untuk memastikan hasilnya sama (di sini: 95 test lulus). Kalau ada yang merah, kirim pesan errornya.
2. **Buat repository GitHub (public)** dan commit bertahap (lihat langkah 4). Dosen menilai commit history.
3. **Deploy online** dan isi URL di README (lihat langkah 5).
4. Ganti **docs/TEST_EVIDENCE.md** dengan output `php artisan test` dari komputermu sendiri (screenshot juga bagus).
5. Tanyakan ke dosen **kelompok/skenario** kamu (A/B/C atau lainnya), lalu sesuaikan `.env`
   (`DELAY_THRESHOLD_HOURS`, rute, carrier di `DemoSeeder.php`).
6. Pastikan kamu **paham kodenya** (lihat langkah 6). Ada sesi interview dan dosen bisa minta ubah kode langsung.

## 3. Cara menjalankan di komputer

Butuh: PHP 8.2+ (ekstensi pdo_mysql), Composer, MySQL 8 (XAMPP/Laragon juga bisa).

```bash
composer install
cp .env.example .env          # Windows: copy .env.example .env
php artisan key:generate
# buat database "cargotrace" di MySQL, sesuaikan DB_USERNAME / DB_PASSWORD di .env
php artisan migrate --seed
php artisan serve
php artisan test              # jalankan automated test
```
Buka http://localhost:8000 dan login `admin@cargotrace.test` / `password`
(juga `operator@cargotrace.test`, `customer@cargotrace.test`).

Butuh internet saat dipakai: Tailwind, Leaflet, Chart.js dimuat dari CDN, dan tile peta OpenStreetMap.

## 4. Upload ke GitHub dengan commit bermakna

```bash
git init
git add composer.json artisan bootstrap config public routes storage .gitignore .env.example
git commit -m "chore: initial Laravel 12 skeleton and configuration"
git add database/migrations app/Models app/Enums
git commit -m "feat: database schema, models and status enums"
git add app/Services app/Support app/Policies app/Http/Middleware app/Providers
git commit -m "feat: service layer (shipment, tracking, ETA/delay, exceptions) and policies"
git add app/Http/Requests app/Http/Resources app/Http/Controllers/Api routes/api.php
git commit -m "feat: REST API with Sanctum, validation and resources"
git add app/Http/Controllers/Web routes/web.php routes/console.php resources public
git commit -m "feat: Blade UI, dashboard, map and external API integration"
git add database/factories database/seeders
git commit -m "feat: factories and demo seed data"
git add tests phpunit.xml
git commit -m "test: unit and feature tests"
git add README.md docs postman Dockerfile docker-compose.yml .dockerignore .github
git commit -m "docs: README, ERD, architecture, Postman, Docker and CI"
git branch -M main
git remote add origin https://github.com/<username>/cargotrace.git
git push -u origin main
```
Lebih bagus lagi kalau commit dibuat bertahap di hari berbeda, dan jika kerja kelompok, tiap anggota commit modulnya.
Jangan commit file `.env`.

## 5. Deploy

Ikuti **docs/DEPLOY.md** (Railway + MySQL, sekitar 10 menit, paling mudah). Proyek sudah disiapkan: saat container
start, otomatis migrate, seed data demo (hanya jika database kosong), dan jalan di HTTPS.
Variabel penting: `APP_KEY` (dari `php artisan key:generate --show`), `APP_URL` (https), `DB_URL`, `APP_DEBUG=false`.
Setelah live, tulis URL-nya di README bagian "Live demo".

## 6. Peta kode untuk interview

| Pertanyaan dosen | Buka file ini |
|---|---|
| Bagaimana mencegah status invalid? | `app/Enums/ShipmentStatus.php` (`allowedNext`) dan `TrackingService::assertValidTransition` |
| Ubah delay threshold? | `.env` `DELAY_THRESHOLD_HOURS` → `config/cargotrace.php` → `app/Services/EtaService.php` |
| Aturan delay LOW/MEDIUM/HIGH? | `EtaService::assess` |
| Kenapa relasi ini hasMany? | `app/Models/Shipment.php` (`items`, `trackingEvents`, `exceptions`) dan `docs/ERD.md` |
| Customer hanya lihat miliknya? | `Shipment::scopeVisibleTo` + `app/Policies/ShipmentPolicy.php` |
| Apa akibat validasi dihapus? | `app/Http/Requests/*` (tanpa itu data invalid masuk DB / 500 error) |
| Mass assignment | `$fillable` di `Shipment` dan `User` (role, status tidak fillable) |
| Business logic di mana? | `app/Services/*` (controller hanya HTTP) |
| API eksternal gagal? | `GeocodingService`, `WeatherService` (try/catch → `ExternalServiceException` → HTTP 503) |
| Audit log | `app/Services/AuditLogger.php` |
| Delay yang berubah karena waktu | `routes/console.php` (`shipments:refresh-delays`, dijadwalkan tiap jam) |

Latihan: ubah `DELAY_THRESHOLD_HOURS` jadi 12, jalankan `php artisan config:clear`, lalu lihat severity berubah.
Latihan lain: tambah satu cargo type di `config/cargotrace.php`, tambah satu kolom di migration + form.

## 7. Batasan yang jujur

* Test sudah dijalankan dan lulus (95 test), tapi tetap jalankan sendiri di komputermu.
* Tailwind via CDN, bukan build Vite (ada di `docs/LIMITATIONS.md`).
* Email notification (advanced) ada tapi default mati: set `EMAIL_NOTIFICATIONS=true` dan isi `MAIL_*` di `.env`. Dengan `MAIL_MAILER=log` email hanya ditulis ke `storage/logs`.
* Kode ini dibantu AI. Brief mengizinkan jika kebijakan dosen membolehkan, tapi kamu wajib bisa menjelaskannya,
  dan sudah dicatat di `docs/ATTRIBUTION.md`.
