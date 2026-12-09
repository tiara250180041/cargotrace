# Known Limitations & Future Work

## 1. Current Limitations

### Frontend Assets and Internet Access

- Tailwind CSS, Leaflet, and Chart.js are loaded from public CDNs without a Node.js build step.
- Production deployment should compile Tailwind CSS and consider self-hosting frontend libraries.
- The application requires internet access to load CDN assets, external map tiles, and external API data.

### Shipment Tracking and Logistics Integration

- The application does not have direct integration with real carriers, ports, or customs systems.
- No physical GPS devices are connected to the application.
- Shipment positions are entered through tracking events by authorized operators.
- The displayed real-time position represents the latest tracking event containing valid coordinates, not continuous GPS tracking.
- The map refreshes its displayed tracking information every 20 seconds.

### External Services

- Geocoding uses the public Nominatim service. Its usage policy and rate limits apply, including approximately one request per second.
- Weather information is provided by Open-Meteo's free non-commercial service and is intended for informational purposes only.
- Weather for a specific address represents the surrounding model grid cell, approximately 1–11 km, rather than measurements from a sensor at that exact location.
- Place searches for small villages and exact house numbers depend on OpenStreetMap data coverage.
- Currency exchange rates use the free ExchangeRate-API tier, which is updated approximately once per day. Rates are informational and may not reflect real-time market prices.
- Weather information for countries is based on manually configured capital-city coordinates in `config/countries.php`. Minor location inaccuracies are possible.

### Maps

- Map tiles are provided by public OpenStreetMap and Esri services. Their availability and usage policies apply.
- Building details are visible only at higher zoom levels and where supported by the map provider.
- Address searches require an internet connection, while previously stored locations remain available in the application.

### News

- The News feature requires an internet connection and depends on external RSS feeds, which may change or become rate-limited.
- News articles are retrieved from sources such as Bing News and Google News RSS. The search is not a complete archive of all published articles.
- Article images are loaded from publisher websites. Some publishers may block image retrieval, causing certain articles to be skipped.
- If all news sources fail, the application displays an error or availability message instead of sample news.
- Illustrations used as fallback covers are original artwork.

### Notifications and Scheduling

- Email notifications are optional and disabled by default through `EMAIL_NOTIFICATIONS`.
- Email notifications are sent synchronously without a queue.
- The default mail configuration writes email messages to application logs.
- Delay information is recalculated when relevant shipment data changes and periodically through the hourly scheduler.
- A server cron entry running `schedule:run` is required for scheduled delay updates.

### Dashboard and Time Zone

- The dashboard calculates average exception resolution time in PHP. This is sufficient for the current application scale, but SQL aggregation would be more efficient for larger datasets.
- The application uses a single configured time zone through `APP_TIMEZONE`, with UTC as the default.
- Individual user time zones are not supported.

## 2. Future Work

The following improvements may be considered in future development:

1. Integrate directly with carrier, port, and customs systems.
2. Support GPS devices for continuous shipment location updates.
3. Introduce queued email notifications and webhook integrations.
4. Add CSV shipment import functionality.
5. Implement service-level agreements (SLAs) for individual carriers.
6. Support multi-leg shipment routes.
7. Introduce REST API versioning.
8. Improve audit log filtering and pagination.
9. Add browser-based automated tests using Laravel Dusk.
10. Compile and optimize frontend assets for production deployment.
11. Use SQL aggregation for dashboard statistics as data volume increases.
12. Support individual user time zones.

## 3. Conclusion

CargoTrace provides shipment management, tracking history, ETA and delay assessment, exception handling, dashboards, maps, and external information services. However, some capabilities depend on public external services, operator-entered tracking information, and scheduled application tasks.

The limitations described above define the current scope of the application and provide a basis for future improvements.
