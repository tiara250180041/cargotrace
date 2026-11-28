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
