<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * External API #2: current weather via Open-Meteo.
 * Business use: operators see conditions at a shipment's current position.
 * It is informational ONLY - it is not used to predict delays.
 */
class WeatherService
{
    private const CODES = [
        0 => 'Cerah', 1 => 'Sebagian besar cerah', 2 => 'Berawan sebagian', 3 => 'Mendung',
        45 => 'Berkabut', 48 => 'Kabut es', 51 => 'Gerimis ringan', 53 => 'Gerimis', 55 => 'Gerimis lebat',
        61 => 'Hujan ringan', 63 => 'Hujan', 65 => 'Hujan lebat', 71 => 'Salju ringan', 73 => 'Salju', 75 => 'Salju lebat',
        80 => 'Hujan lokal', 81 => 'Hujan lokal lebat', 82 => 'Hujan lokal sangat lebat',
        95 => 'Badai petir', 96 => 'Badai petir disertai hujan es', 99 => 'Badai petir hebat disertai hujan es',
    ];

    /**
     * @return array<string, mixed>|null  null when the provider has no data for the position
     *
     * @throws ExternalServiceException when the service is down, times out or errors
     */
    public function current(float $latitude, float $longitude): ?array
    {
        $cfg = config('services.weather');
        $key = sprintf('weather:%.2f:%.2f', $latitude, $longitude);

        if ($cached = Cache::get($key)) {
            return $cached;
        }

        $query = [
            'latitude' => $latitude,
            'longitude' => $longitude,
            'current' => 'temperature_2m,wind_speed_10m,precipitation,weather_code',
            'timezone' => 'UTC',
        ];
        if (! empty($cfg['api_key'])) {
            $query['apikey'] = $cfg['api_key']; // from .env only
        }

        try {
            $response = Http::baseUrl($cfg['base_url'])
                ->acceptJson()
                ->timeout($cfg['timeout'])
                ->retry(1, 200)
                ->get('/v1/forecast', $query)
                ->throw();
        } catch (ConnectionException) {
            throw new ExternalServiceException('Layanan cuaca tidak merespons atau tidak dapat dijangkau.');
        } catch (RequestException $e) {
            throw new ExternalServiceException('Layanan cuaca mengembalikan galat (HTTP '.$e->response->status().').');
        } catch (Throwable) {
            throw new ExternalServiceException('Layanan cuaca gagal secara tak terduga.');
        }

        $current = $response->json('current');

        if (! is_array($current) || ! isset($current['temperature_2m'])) {
            return null; // empty data
        }

        $result = [
            'temperature_c' => $current['temperature_2m'],
            'wind_kmh' => $current['wind_speed_10m'] ?? null,
            'precipitation_mm' => $current['precipitation'] ?? null,
            'description' => self::CODES[$current['weather_code'] ?? -1] ?? 'Tidak diketahui',
            'observed_at' => $current['time'] ?? null,
            'source' => 'Open-Meteo',
        ];

        Cache::put($key, $result, now()->addMinutes((int) $cfg['cache_minutes']));

        return $result;
    }
    /**
     * Current weather for many positions in ONE Open-Meteo request (used by the all-countries page).
     *
     * @param  array<string, array{0: float, 1: float}>  $positions  key => [latitude, longitude]
     * @return array<string, array<string, mixed>|null>  key => weather (null when the provider has no data)
     *
     * @throws ExternalServiceException
     */
    public function currentMany(array $positions): array
    {
        $cfg = config('services.weather');
        $result = [];
        $missing = [];

        foreach ($positions as $k => [$lat, $lng]) {
            $cached = Cache::get(sprintf('weather:%.2f:%.2f', $lat, $lng));
            if ($cached) {
                $result[$k] = $cached;
            } else {
                $missing[$k] = [$lat, $lng];
            }
        }
        if ($missing === []) {
            return $result;
        }

        $query = [
            'latitude' => implode(',', array_column($missing, 0)),
            'longitude' => implode(',', array_column($missing, 1)),
            'current' => 'temperature_2m,wind_speed_10m,precipitation,weather_code',
            'timezone' => 'UTC',
        ];
        if (! empty($cfg['api_key'])) {
            $query['apikey'] = $cfg['api_key'];
        }

        try {
            $response = Http::baseUrl($cfg['base_url'])
                ->acceptJson()
                ->timeout($cfg['timeout'] * 2)
                ->retry(1, 200)
                ->get('/v1/forecast', $query)
                ->throw();
        } catch (ConnectionException) {
            throw new ExternalServiceException('Layanan cuaca tidak merespons atau tidak dapat dijangkau.');
        } catch (RequestException $e) {
            throw new ExternalServiceException('Layanan cuaca mengembalikan galat (HTTP '.$e->response->status().').');
        } catch (Throwable) {
            throw new ExternalServiceException('Layanan cuaca gagal secara tak terduga.');
        }

        $body = $response->json();
        // One position returns a single object, several positions return a list in request order.
        $items = is_array($body) && array_is_list($body) ? $body : [$body];

        $i = 0;
        foreach ($missing as $k => [$lat, $lng]) {
            $current = $items[$i++]['current'] ?? null;
            if (! is_array($current) || ! isset($current['temperature_2m'])) {
                $result[$k] = null;

                continue;
            }
            $w = [
                'temperature_c' => $current['temperature_2m'],
                'wind_kmh' => $current['wind_speed_10m'] ?? null,
                'precipitation_mm' => $current['precipitation'] ?? null,
                'description' => self::CODES[$current['weather_code'] ?? -1] ?? 'Tidak diketahui',
                'observed_at' => $current['time'] ?? null,
                'source' => 'Open-Meteo',
            ];
            Cache::put(sprintf('weather:%.2f:%.2f', $lat, $lng), $w, now()->addMinutes((int) $cfg['cache_minutes']));
            $result[$k] = $w;
        }

        return $result;
    }

    /** Full WMO weather-code table (description + emoji). */
    public const WMO = [
        0 => ['Cerah', '☀️', '🌙'], 1 => ['Sebagian besar cerah', '🌤️', '🌙'], 2 => ['Berawan sebagian', '⛅', '☁️'], 3 => ['Mendung', '☁️', '☁️'],
        45 => ['Berkabut', '🌫️', '🌫️'], 48 => ['Kabut es', '🌫️', '🌫️'],
        51 => ['Gerimis ringan', '🌦️', '🌧️'], 53 => ['Gerimis', '🌦️', '🌧️'], 55 => ['Gerimis lebat', '🌧️', '🌧️'], 56 => ['Gerimis beku', '🌧️', '🌧️'], 57 => ['Gerimis beku lebat', '🌧️', '🌧️'],
        61 => ['Hujan ringan', '🌦️', '🌧️'], 63 => ['Hujan', '🌧️', '🌧️'], 65 => ['Hujan lebat', '🌧️', '🌧️'], 66 => ['Hujan beku', '🌧️', '🌧️'], 67 => ['Hujan beku lebat', '🌧️', '🌧️'],
        71 => ['Salju ringan', '🌨️', '🌨️'], 73 => ['Salju', '❄️', '❄️'], 75 => ['Salju lebat', '❄️', '❄️'], 77 => ['Butiran salju', '❄️', '❄️'],
        80 => ['Hujan lokal', '🌦️', '🌧️'], 81 => ['Hujan lokal lebat', '🌧️', '🌧️'], 82 => ['Hujan lokal sangat lebat', '⛈️', '⛈️'], 85 => ['Hujan salju lokal', '🌨️', '🌨️'], 86 => ['Hujan salju lokal lebat', '❄️', '❄️'],
        95 => ['Badai petir', '⛈️', '⛈️'], 96 => ['Badai petir disertai hujan es', '⛈️', '⛈️'], 99 => ['Badai petir hebat disertai hujan es', '⛈️', '⛈️'],
    ];

    /** @return array{0:string,1:string} description + emoji */
    public static function describe(?int $code, bool $day = true): array
    {
        $row = self::WMO[$code ?? -1] ?? ['Tidak diketahui', '🌡️', '🌡️'];

        return [$row[0], $day ? $row[1] : $row[2]];
    }

    public static function compass(?float $deg): ?string
    {
        if ($deg === null) {
            return null;
        }

        return ['U', 'UTL', 'TL', 'TTL', 'T', 'TTG', 'TG', 'STG', 'S', 'SBD', 'BD', 'BBD', 'B', 'BBL', 'BL', 'UBL'][(int) round(fmod($deg + 360, 360) / 22.5) % 16];
    }

    /**
     * Full forecast for ANY point on Earth (a city, village, street address or a spot clicked on the map):
     * current conditions, the next 48 hours and 7 days. Real data from Open-Meteo.
     *
     * @return array<string, mixed>|null  null when the provider has no data for the position
     *
     * @throws ExternalServiceException
     */
    public function forecast(float $latitude, float $longitude, bool $fresh = false): ?array
    {
        $cfg = config('services.weather');
        $key = sprintf('forecast:%.3f:%.3f', $latitude, $longitude);

        if (! $fresh && ($cached = Cache::get($key))) {
            return $cached;
        }

        $query = [
            'latitude' => $latitude, 'longitude' => $longitude, 'timezone' => 'auto', 'forecast_days' => 7, 'wind_speed_unit' => 'kmh',
            'current' => 'temperature_2m,relative_humidity_2m,apparent_temperature,is_day,precipitation,weather_code,cloud_cover,pressure_msl,surface_pressure,wind_speed_10m,wind_direction_10m,wind_gusts_10m',
            'hourly' => 'temperature_2m,relative_humidity_2m,precipitation_probability,precipitation,weather_code,wind_speed_10m,wind_direction_10m,is_day',
            'daily' => 'weather_code,temperature_2m_max,temperature_2m_min,precipitation_sum,precipitation_probability_max,wind_speed_10m_max,wind_direction_10m_dominant,sunrise,sunset,uv_index_max',
        ];
        if (! empty($cfg['api_key'])) {
            $query['apikey'] = $cfg['api_key'];
        }

        try {
            $json = Http::baseUrl($cfg['base_url'])->acceptJson()->timeout($cfg['timeout'] * 2)->retry(1, 200)->get('/v1/forecast', $query)->throw()->json();
        } catch (ConnectionException) {
            throw new ExternalServiceException('Layanan cuaca tidak merespons atau tidak dapat dijangkau.');
        } catch (RequestException $e) {
            throw new ExternalServiceException('Layanan cuaca mengembalikan galat (HTTP '.$e->response->status().').');
        } catch (Throwable) {
            throw new ExternalServiceException('Layanan cuaca gagal secara tak terduga.');
        }

        $c = $json['current'] ?? null;
        if (! is_array($c) || ! isset($c['temperature_2m'])) {
            return null;
        }

        $day = (bool) ($c['is_day'] ?? 1);
        [$desc, $icon] = self::describe($c['weather_code'] ?? null, $day);
        $dir = $c['wind_direction_10m'] ?? null;

        // hourly: from the current hour, 48 entries
        $h = $json['hourly'] ?? [];
        $times = $h['time'] ?? [];
        $start = 0;
        foreach ($times as $i => $t) {
            if ($t >= substr((string) ($c['time'] ?? ''), 0, 13).':00') {
                $start = $i;
                break;
            }
        }
        $hourly = [];
        for ($i = $start; $i < min($start + 48, count($times)); $i++) {
            [$d, $ic] = self::describe($h['weather_code'][$i] ?? null, (bool) ($h['is_day'][$i] ?? 1));
            $hourly[] = [
                'time' => $times[$i], 'temperature_c' => $h['temperature_2m'][$i] ?? null, 'humidity' => $h['relative_humidity_2m'][$i] ?? null,
                'rain_probability' => $h['precipitation_probability'][$i] ?? null, 'precipitation_mm' => $h['precipitation'][$i] ?? null,
                'wind_kmh' => $h['wind_speed_10m'][$i] ?? null, 'wind_direction' => self::compass($h['wind_direction_10m'][$i] ?? null),
                'description' => $d, 'icon' => $ic,
            ];
        }

        $d = $json['daily'] ?? [];
        $daily = [];
        foreach ($d['time'] ?? [] as $i => $date) {
            [$dd, $ic] = self::describe($d['weather_code'][$i] ?? null);
            $daily[] = [
                'date' => $date, 'description' => $dd, 'icon' => $ic,
                'max_c' => $d['temperature_2m_max'][$i] ?? null, 'min_c' => $d['temperature_2m_min'][$i] ?? null,
                'precipitation_mm' => $d['precipitation_sum'][$i] ?? null, 'rain_probability' => $d['precipitation_probability_max'][$i] ?? null,
                'wind_max_kmh' => $d['wind_speed_10m_max'][$i] ?? null, 'wind_direction' => self::compass($d['wind_direction_10m_dominant'][$i] ?? null),
                'sunrise' => $d['sunrise'][$i] ?? null, 'sunset' => $d['sunset'][$i] ?? null, 'uv_index' => $d['uv_index_max'][$i] ?? null,
            ];
        }

        $result = [
            'latitude' => $json['latitude'] ?? $latitude, 'longitude' => $json['longitude'] ?? $longitude,
            'elevation_m' => $json['elevation'] ?? null, 'timezone' => $json['timezone'] ?? null,
            'current' => [
                'time' => $c['time'] ?? null, 'is_day' => $day, 'description' => $desc, 'icon' => $icon,
                'temperature_c' => $c['temperature_2m'], 'feels_like_c' => $c['apparent_temperature'] ?? null,
                'humidity' => $c['relative_humidity_2m'] ?? null, 'cloud_cover' => $c['cloud_cover'] ?? null,
                'pressure_hpa' => $c['pressure_msl'] ?? null, 'surface_pressure_hpa' => $c['surface_pressure'] ?? null,
                'wind_kmh' => $c['wind_speed_10m'] ?? null, 'wind_gust_kmh' => $c['wind_gusts_10m'] ?? null,
                'wind_degrees' => $dir, 'wind_direction' => self::compass($dir),
                'precipitation_mm' => $c['precipitation'] ?? null,
            ],
            'hourly' => $hourly,
            'daily' => $daily,
            'source' => 'Open-Meteo',
            'fetched_at' => now()->toIso8601String(),
        ];

        Cache::put($key, $result, now()->addMinutes(10));

        return $result;
    }
}
