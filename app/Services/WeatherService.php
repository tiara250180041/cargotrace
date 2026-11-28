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
        0 => 'Clear sky', 1 => 'Mainly clear', 2 => 'Partly cloudy', 3 => 'Overcast',
        45 => 'Fog', 48 => 'Rime fog', 51 => 'Light drizzle', 53 => 'Drizzle', 55 => 'Dense drizzle',
        61 => 'Light rain', 63 => 'Rain', 65 => 'Heavy rain', 71 => 'Light snow', 73 => 'Snow', 75 => 'Heavy snow',
        80 => 'Rain showers', 81 => 'Heavy rain showers', 82 => 'Violent rain showers',
        95 => 'Thunderstorm', 96 => 'Thunderstorm with hail', 99 => 'Severe thunderstorm with hail',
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
            throw new ExternalServiceException('Weather service timed out or is unreachable.');
        } catch (RequestException $e) {
            throw new ExternalServiceException('Weather service returned an error (HTTP '.$e->response->status().').');
        } catch (Throwable) {
            throw new ExternalServiceException('Weather service failed unexpectedly.');
        }

        $current = $response->json('current');

        if (! is_array($current) || ! isset($current['temperature_2m'])) {
            return null; // empty data
        }

        $result = [
            'temperature_c' => $current['temperature_2m'],
            'wind_kmh' => $current['wind_speed_10m'] ?? null,
            'precipitation_mm' => $current['precipitation'] ?? null,
            'description' => self::CODES[$current['weather_code'] ?? -1] ?? 'Unknown',
            'observed_at' => $current['time'] ?? null,
            'source' => 'Open-Meteo',
        ];

        Cache::put($key, $result, now()->addMinutes((int) $cfg['cache_minutes']));

        return $result;
    }
}
