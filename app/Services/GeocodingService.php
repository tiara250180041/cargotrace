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
     * @return list<array{display_name: string, latitude: float, longitude: float}>  empty list when nothing is found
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
                ->get('/search', ['q' => $query, 'format' => 'jsonv2', 'limit' => 5])
                ->throw();
        } catch (ConnectionException) {
            throw new ExternalServiceException('Geocoding service timed out or is unreachable.');
        } catch (RequestException $e) {
            throw new ExternalServiceException('Geocoding service returned an error (HTTP '.$e->response->status().').');
        } catch (Throwable) {
            throw new ExternalServiceException('Geocoding service failed unexpectedly.');
        }

        $rows = $response->json();

        if (! is_array($rows)) {
            throw new ExternalServiceException('Geocoding service returned an invalid response.');
        }

        $results = [];
        foreach ($rows as $row) {
            if (isset($row['lat'], $row['lon'])) {
                $results[] = [
                    'display_name' => (string) ($row['display_name'] ?? $query),
                    'latitude' => (float) $row['lat'],
                    'longitude' => (float) $row['lon'],
                ];
            }
        }

        return $results; // [] = "no data", handled by the caller
    }
}
