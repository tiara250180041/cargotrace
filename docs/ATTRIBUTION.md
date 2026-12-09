# Attribution

This document lists the frameworks, libraries, external services, datasets, and other resources used in CargoTrace.

## Third-Party Components and Services

| Component | Use | License / Source |
|---|---|---|
| Laravel 12, Sanctum, Tinker | Application framework, API authentication, and development tools | MIT — https://laravel.com |
| PHPUnit, Mockery, FakerPHP, Collision | Automated testing and test utilities | BSD-3 / MIT |
| Tailwind CSS (Play CDN) | User interface styling | MIT — https://tailwindcss.com |
| Leaflet 1.9.4 | Interactive maps | BSD-2 — https://leafletjs.com |
| OpenStreetMap | Map data and geographic information | ODbL — https://www.openstreetmap.org/copyright |
| Nominatim | Address and place geocoding | https://operations.osmfoundation.org/policies/nominatim/ |
| Open-Meteo | Weather information and forecasts | CC BY 4.0 — https://open-meteo.com |
| ExchangeRate-API (open.er-api.com) | Currency exchange-rate information | https://www.exchangerate-api.com |
| Esri World Imagery | Optional satellite map layer | https://www.esri.com |
| Inter font (Google Fonts) | User interface typography | SIL Open Font License — https://fonts.google.com/specimen/Inter |
| Chart.js 4.4.1 | Dashboard charts and visualizations | MIT — https://www.chartjs.org |

## Map Data and Attribution

- OpenStreetMap data is used for map visualization. Copyright and attribution are displayed on the maps.
- Esri World Imagery and reference layers are used for the optional satellite map view. Attribution is displayed on the map.
- Nominatim is used for searching geographic locations and addresses, subject to its usage policy.

## News Sources and Media

- News headlines are retrieved from BBC News, Al Jazeera, The Guardian, NPR, and Antara News RSS feeds.
- Additional news searches use Bing News RSS and Google News RSS.
- News content and photographs belong to their respective publishers. News cards link to the original publisher pages.
- Original illustrations are used as fallback artwork when publisher images cannot be retrieved.

## Framework and Application Code

- The framework skeleton files, including `artisan`, `public/index.php`, `bootstrap/app.php`, and files under `config/`, follow the official Laravel application structure.
- Application-specific code was developed for this project with the assistance of an AI tool (Claude). The code has been reviewed as part of the project development process.
- The original Reports page layout was created by the student and converted into a Blade view.
- Carrier names, company names, and persons included in the demonstration data are fictional.

## External Service Notes

- Open-Meteo provides weather information. Weather results are informational and are not used as a direct predictor of shipment delays.
- Exchange-rate information is provided by the free ExchangeRate-API service and may not reflect real-time market rates.
- External services depend on internet connectivity, availability, and their respective usage policies.

