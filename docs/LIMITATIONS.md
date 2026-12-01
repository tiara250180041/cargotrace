# Known limitations & future work

* Tailwind CSS, Leaflet and Chart.js are loaded from public CDNs (no Node build step). For production, compile Tailwind
  and self-host the libraries; the app needs internet access for these assets and for map tiles.
* No real carrier/port/customs integration and no GPS devices (out of scope). Positions are entered by operators.
* Geocoding uses the public Nominatim service (max ~1 request/second, usage policy applies). Weather uses Open-Meteo's
  free non-commercial tier and is informational only.
* Email notifications are optional and off by default (`EMAIL_NOTIFICATIONS`); they are sent synchronously (no queue) and the default mailer only writes to the log.
* Delay status is recomputed on changes and hourly by the scheduler; a cron entry for `schedule:run` is required.
* The dashboard averages exception resolution time in PHP (fine at this scale; use SQL aggregates for big data).
* Single time zone (`APP_TIMEZONE`, default UTC); no per-user time zone.
* Future work: email/webhook notifications, CSV import, per-carrier SLAs, multi-leg routes, REST API versioning, pagination of
  audit log filters, browser (Dusk) tests.

* Exchange rates come from the free ExchangeRate-API tier (updated about once a day) and are informational, not financial advice. Weather for all countries is taken at each country's capital city only (coordinates in `config/countries.php`, written by hand: small inaccuracies are possible).

- Posisi "real-time" = event tracking terakhir yang punya koordinat (bukan GPS langsung); peta memperbarui tiap 20 detik.
- Artikel News adalah konten demo; ilustrasi adalah karya orisinal.
- Pencarian alamat di peta memakai Nominatim (butuh internet; lokasi tersimpan tetap dicari tanpa internet).

- Live news needs internet; RSS feeds can change or be rate limited. Pictures are hotlinked from publishers (fallback: illustrated cover).
- Search covers any topic through Bing/Google News RSS, but it is not a full archive of every article in the world.
- Map tiles from OpenStreetMap/Esri are free public servers (usage policy applies); buildings are visible at max zoom where the provider has data.

- News butuh internet. Jika semua sumber gagal, halaman menampilkan pesan, bukan berita contoh.
- Foto di-hotlink dari penerbit; sebagian situs bisa memblokir pengambilan og:image sehingga artikelnya dilewati.

- Weather for a house address is the model grid cell around it (Open-Meteo, ~1-11 km), not a sensor on that roof.
- Place search for tiny villages / exact house numbers depends on OpenStreetMap coverage.
