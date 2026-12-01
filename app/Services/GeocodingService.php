<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * External API #1: geocoding via OpenStreetMap Nominatim.
 * Business use: operators type a place name and get coordinates for a Location,
 * instead of looking up latitude/longitude by hand.
 */
class GeocodingService
{
    /**
     * @return list<array{display_name: string, latitude: float, longitude: float, boundingbox: ?list<float>}>  empty list when nothing is found
     *
     * @throws ExternalServiceException when the service is down, times out or errors
     */
    public function search(string $query): array
    {
        $cfg = config('services.geocoding');

        try {
            $response = Http::baseUrl($cfg['base_url'])
                ->withHeaders(['User-Agent' => $cfg['user_agent']]) // required by Nominatim policy
                ->acceptJson()
                ->timeout($cfg['timeout'])
                ->retry(1, 200)
                ->get('/search', ['q' => $query, 'format' => 'jsonv2', 'limit' => 8])
                ->throw();
        } catch (ConnectionException) {
            throw new ExternalServiceException('Layanan pencarian lokasi tidak merespons atau tidak dapat dijangkau.');
        } catch (RequestException $e) {
            throw new ExternalServiceException('Layanan pencarian lokasi mengembalikan galat (HTTP '.$e->response->status().').');
        } catch (Throwable) {
            throw new ExternalServiceException('Layanan pencarian lokasi gagal secara tak terduga.');
        }

        $rows = $response->json();

        if (! is_array($rows)) {
            throw new ExternalServiceException('Layanan pencarian lokasi mengembalikan respons yang tidak valid.');
        }

        $results = [];
        foreach ($rows as $row) {
            if (isset($row['lat'], $row['lon'])) {
                $results[] = [
                    'display_name' => (string) ($row['display_name'] ?? $query),
                    'latitude' => (float) $row['lat'],
                    'longitude' => (float) $row['lon'],
                    // [south, north, west, east]: lets the map fit a whole country / city, not just one point
                    'boundingbox' => isset($row['boundingbox']) && is_array($row['boundingbox']) && count($row['boundingbox']) === 4
                        ? array_map('floatval', array_values($row['boundingbox'])) : null,
                ];
            }
        }

        return $results; // [] = "no data", handled by the caller
    }

    /**
     * Find ANY place on Earth: countries, cities, districts, villages, postcodes and street addresses.
     * Open-Meteo geocoding (cities/villages/regions) + Nominatim (addresses, districts) are merged.
     * One of them failing is tolerated; both failing throws.
     *
     * @return list<array{name: string, label: string, latitude: float, longitude: float, kind: string, country_code: ?string}>
     *
     * @throws ExternalServiceException
     */
    public function places(string $query): array
    {
        $cfg = config('services.geocoding');
        $out = [];
        $failures = 0;

        try {
            $rows = Http::acceptJson()->timeout($cfg['timeout'])->get($cfg['places_url'], ['name' => $query, 'count' => 10, 'language' => 'en', 'format' => 'json'])->throw()->json('results', []);
            foreach ((array) $rows as $r) {
                if (! isset($r['latitude'], $r['longitude'])) {
                    continue;
                }
                $parts = array_values(array_unique(array_filter([$r['name'] ?? null, $r['admin3'] ?? null, $r['admin2'] ?? null, $r['admin1'] ?? null, $r['country'] ?? null])));
                $out[] = [
                    'name' => (string) ($r['name'] ?? $query), 'label' => implode(', ', $parts), 'latitude' => (float) $r['latitude'], 'longitude' => (float) $r['longitude'],
                    'kind' => (string) ($r['feature_code'] ?? 'place'), 'country_code' => $r['country_code'] ?? null,
                ];
            }
        } catch (Throwable) {
            $failures++;
        }

        try {
            foreach ($this->search($query) as $r) {
                $out[] = [
                    'name' => trim(explode(',', $r['display_name'])[0]), 'label' => $r['display_name'], 'latitude' => $r['latitude'], 'longitude' => $r['longitude'],
                    'kind' => 'address', 'country_code' => null,
                ];
            }
        } catch (Throwable) {
            $failures++;
        }

        if ($failures === 2) {
            throw new ExternalServiceException('Pencarian tempat sedang tidak dapat dijangkau.');
        }

        // de-duplicate places that are (almost) the same point
        $seen = [];

        return array_values(array_filter($out, function ($p) use (&$seen) {
            $k = round($p['latitude'], 2).':'.round($p['longitude'], 2);

            return isset($seen[$k]) ? false : ($seen[$k] = true);
        }));
    }

    /** Name of the place at a clicked point (Nominatim reverse). Never throws: falls back to the coordinates. */
    public function reverse(float $latitude, float $longitude): string
    {
        $cfg = config('services.geocoding');
        try {
            $r = Http::baseUrl($cfg['base_url'])->withHeaders(['User-Agent' => $cfg['user_agent']])->acceptJson()->timeout($cfg['timeout'])
                ->get('/reverse', ['lat' => $latitude, 'lon' => $longitude, 'format' => 'jsonv2', 'zoom' => 14])->json();
            if (! empty($r['display_name'])) {
                return (string) $r['display_name'];
            }
        } catch (Throwable) {
            // fall through
        }

        return sprintf('%.4f, %.4f', $latitude, $longitude);
    }
}
