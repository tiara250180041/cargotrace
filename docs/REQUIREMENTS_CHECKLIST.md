
# Requirements Checklist (UAS Brief, Slides 1–25)

Every mandatory item of the lecturer's brief and where it lives in this project. "Test" names an automated test (`php artisan test`).

| # | Mandatory item (slide) | Status | Where / how |
|---|---|---|---|
| 1 | Roles: Administrator, Operator, Customer; authorization on the server (5, 13) | Done | `role:` route middleware, `app/Policies`, Form Requests; `SecurityTest`, `DashboardAndWebTest` |
| 2 | Shipment lifecycle with validated status transitions, terminal status (6) | Done | `ShipmentStatus` enum + `ShipmentService`; `EtaShipmentTest`, `ShipmentStatusTest` (invalid transitions) |
| 3 | Minimum shipment data (number, customer, carrier, origin, destination, cargo type, weight/volume, expected dates, status) + items (6, 11) | Done | `shipments`, `shipment_items` migrations; `ShipmentApiTest` |
| 4 | Tracking events are historical, ordered, with location, lat/lng, description, creator, time validation (7) | Done | `TrackingService`, `tracking_events`; `TrackingApiTest` |
| 5 | Timeline: chronological, normal vs exception events, current location from latest valid event, customer sees only own (7) | Done | Shipment page timeline; `TrackingApiTest`, `SecurityTest` |
| 6 | ETA vs expected arrival, delay duration, group threshold, reason + values shown (8) | Done | `EtaService`, `DELAY_THRESHOLD_HOURS` (.env / config); `EtaServiceTest` |
| 7 | Severity rule 0-6h LOW, >6-24h MEDIUM, >24h HIGH, configurable (8) | Done | `EtaService` + `config/cargotrace.php`; `EtaServiceTest` boundary data sets |
| 8 | Exceptions: 6 types, severity, OPEN/INVESTIGATING/RESOLVED, detected/resolved timestamps (8) | Done | `ExceptionService`, `shipment_exceptions`; `ExceptionApiTest` |
| 9 | Map: Leaflet + OpenStreetMap, origin/destination/tracking markers, popups, attribution (9) | Done | `public/js/app.js`, shipment page + dashboard + Locations map |
| 10 | External API with business use, HTTP Client, timeout/error/empty handling, key in .env, weather not a delay predictor (9) | Done (4 integrations) | Geocoding (Nominatim), Weather (Open-Meteo), Currency (open.er-api.com), News (RSS); `ExternalApiTest`, `CurrencyAndCountryWeatherTest`, `WeatherExplorerTest`, `TransportMapNewsTest` |
| 11 | Dashboard from the database: totals, in transit, delivered, delayed, open exceptions, by status/carrier, rates (10) | Done | `DashboardService`, Chart.js; `DashboardAndWebTest` |
| 12 | Search/filter: number, status, carrier, origin, destination, date range, delay status, sorting, server-side pagination (10) | Done | `ShipmentFilterRequest`, `Shipment` scopes; `ShipmentApiTest` |
| 13 | In-app notifications (email advanced) + audit log of important changes with actor/action/time/entity (10) | Done | `NotificationService`, `ShipmentNotificationMail`, `AuditLogger`, Audit Log page |
| 14 | Data model: users, shipments, shipment_items, carriers, locations, tracking_events, shipment_exceptions, notifications, audit_logs, payments with foreign keys, unique constraints, and indexes (11) | Done | `database/migrations`, `docs/ERD.md` |
| 15 | REST API endpoints listed in slide 12 (auth, shipments CRUD, tracking, carriers, locations, exceptions) (12) | Done | `routes/api.php`; Postman collection `postman/` |
| 16 | JSON, 200/201/401/403/404/422, pagination, filters, no stack traces, Postman collection (13) | Done | Consistent error format in `bootstrap/app.php`; `SecurityTest` |
| 17 | Stack: Laravel 12, Blade, Tailwind, vanilla JS + Fetch, MySQL, Eloquent, Sanctum, HTTP Client, Leaflet, Chart.js (14) | Done | `composer.json`, layouts |
| 18 | Architecture: services separate from controllers (15) | Done | `ShipmentService`, `TrackingService`, `EtaService`, `ExceptionService`, + Map/Weather/News services; `docs/ARCHITECTURE.md` |
| 19 | Security: hashing, auth middleware, validation, CSRF/XSS/SQLi, mass assignment, no secrets in repo (16) | Done | `$fillable`, Form Requests, `.env.example`, `.gitignore`; `SecurityTest` |
| 20 | Tests: auth, shipment CRUD + authorization, tracking + invalid transitions, ETA rules; how to run in README (16) | Done | **145 tests passed (1,994 assertions)**; README "Testing"; command: `php artisan test` |
| 21 | Docs: English README, ERD + data dictionary, architecture, API docs, test evidence, limitations, attribution (18) | Done | `README.md`, `docs/` |
| 22 | Group scenario parameters (threshold, route, KPI, exception) (20, 23) | Parameterised | `.env` `DELAY_THRESHOLD_HOURS`; dashboard shows all three KPIs - set your group's values |
| 23 | Migrations + seeders, demo data consistent (22) | Done | `php artisan migrate:fresh --seed`; `DemoSeeder` |

## Items That Only YOU Can Finish (Cannot Be Done Inside a ZIP)

- Public GitHub repository with meaningful, gradual commit history (slides 2, 18, 20).
- Live deployment URL + demo account (slides 18, 22, 24) - see `docs/DEPLOY.md`.
- Your own group's parameters from the lecturer (slide 23) in `.env`.
- Understanding the code for the code-ownership interview (slide 19).

## Extra Features Beyond the Brief

Air / Sea / Land transport modes, live vehicle map with search, worldwide weather explorer (hourly + 7-day), currency converter, live real-news page with photos, animated login.
