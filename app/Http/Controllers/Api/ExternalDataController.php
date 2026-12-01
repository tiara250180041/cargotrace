<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Location;
use App\Models\Shipment;
use App\Services\CurrencyService;
use App\Services\ExternalServiceException;
use App\Services\GeocodingService;
use App\Services\WeatherService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/**
 * Shared by the API routes and the web (session) routes used by the browser's Fetch calls.
 * Every external failure is converted to a clean JSON error (503) - never a stack trace.
 */
class ExternalDataController extends Controller
{
    /** GET geocode?q=Rotterdam  (admin / operator) */
    public function geocode(Request $request, GeocodingService $geocoding): JsonResponse
    {
        $validated = $request->validate(['q' => ['required', 'string', 'min:2', 'max:150']]);

        try {
            $results = $geocoding->search($validated['q']);
        } catch (ExternalServiceException $e) {
            return response()->json(['message' => $e->getMessage()], 503);
        }

        return response()->json([
            'data' => $results,
            'message' => $results === [] ? 'Tempat yang dicari tidak ditemukan.' : 'OK',
        ]);
    }

    /** GET shipments/{shipment}/weather : weather at the shipment's latest known position. */
    public function weather(Shipment $shipment, WeatherService $weather): JsonResponse
    {
        Gate::authorize('view', $shipment);

        $shipment->load(['latestPositionEvent', 'origin']);
        $event = $shipment->latestPositionEvent;
        $lat = $event?->latitude ?? $shipment->origin?->latitude;
        $lng = $event?->longitude ?? $shipment->origin?->longitude;

        if ($lat === null || $lng === null) {
            return response()->json(['data' => null, 'message' => 'Pengiriman ini belum punya posisi.']);
        }

        try {
            $data = $weather->current((float) $lat, (float) $lng);
        } catch (ExternalServiceException $e) {
            return response()->json(['message' => $e->getMessage()], 503);
        }

        return response()->json([
            'data' => $data,
            'message' => $data === null ? 'Data cuaca untuk posisi ini tidak tersedia.' : 'OK',
            'note' => 'Hanya sebagai informasi. Cuaca tidak dipakai untuk memprediksi keterlambatan.',
            'position' => ['latitude' => (float) $lat, 'longitude' => (float) $lng],
        ]);
    }
    /** GET locations/{location}/weather : current weather at a location (used by the per-country weather page). */
    public function locationWeather(Location $location, WeatherService $weather): JsonResponse
    {
        try {
            $data = $weather->current((float) $location->latitude, (float) $location->longitude);
        } catch (ExternalServiceException $e) {
            return response()->json(['message' => $e->getMessage()], 503);
        }

        return response()->json([
            'data' => $data,
            'message' => $data === null ? 'Data cuaca untuk lokasi ini tidak tersedia.' : 'OK',
            'note' => 'Hanya sebagai informasi. Cuaca tidak dipakai untuk memprediksi keterlambatan.',
            'location' => ['name' => $location->name, 'city' => $location->city, 'country' => $location->country],
        ]);
    }

    /** GET currency?from=IDR&to=USD&amount=1000000 : exchange-rate conversion (works in both directions). */
    public function currency(Request $request, CurrencyService $currency): JsonResponse
    {
        $codes = array_keys(CurrencyService::supported());

        $v = $request->validate([
            'from' => ['required', 'string', Rule::in($codes)],
            'to' => ['required', 'string', Rule::in($codes)],
            'amount' => ['nullable', 'numeric', 'min:0', 'max:1000000000000'],
        ]);

        try {
            $data = $currency->convert($v['from'], $v['to'], (float) ($v['amount'] ?? 1));
        } catch (ExternalServiceException $e) {
            return response()->json(['message' => $e->getMessage()], 503);
        }

        return response()->json(['data' => $data, 'message' => 'OK', 'note' => 'Kurs hanya sebagai informasi, bukan saran keuangan.']);
    }
    /** GET weather/countries?codes=ID,US,NL : current weather at the capital of each country (max 50 per call). */
    public function countryWeather(Request $request, WeatherService $weather): JsonResponse
    {
        $countries = config('countries');
        $v = $request->validate([
            'codes' => ['required', 'string', 'max:400'],
        ]);

        $codes = array_values(array_unique(array_filter(array_map('strtoupper', array_map('trim', explode(',', $v['codes']))))));
        if ($codes === [] || count($codes) > 50 || array_diff($codes, array_keys($countries)) !== []) {
            return response()->json(['message' => 'Kolom codes harus berisi 1-50 kode negara ISO yang valid.', 'errors' => ['codes' => ['Kode negara tidak valid.']]], 422);
        }

        $positions = [];
        foreach ($codes as $code) {
            $positions[$code] = [$countries[$code][3], $countries[$code][4]];
        }

        try {
            $data = $weather->currentMany($positions);
        } catch (ExternalServiceException $e) {
            return response()->json(['message' => $e->getMessage()], 503);
        }

        return response()->json([
            'data' => $data,
            'message' => 'OK',
            'note' => 'Cuaca di ibu kota tiap negara. Hanya sebagai informasi; tidak dipakai untuk memprediksi keterlambatan.',
        ]);
    }

    /** GET currency/rates?base=IDR : rate of every country's currency against the base currency. */
    public function currencyRates(Request $request, CurrencyService $currency): JsonResponse
    {
        $v = $request->validate(['base' => ['required', 'string', Rule::in(array_keys(CurrencyService::supported()))]]);

        try {
            $table = $currency->table($v['base']);
        } catch (ExternalServiceException $e) {
            return response()->json(['message' => $e->getMessage()], 503);
        }

        $rows = [];
        foreach (config('countries') as $code => [$name, $cur, $curName]) {
            $rows[] = [
                'country_code' => $code, 'country' => config('countries_id.'.$code, $name), 'currency' => $cur, 'currency_name' => config('currencies.'.$cur.'.0', $curName),
                'rate' => $table['rates'][$cur] ?? null,
            ];
        }

        return response()->json([
            'data' => ['base' => $table['base'], 'rate_date' => $table['date'], 'rows' => $rows],
            'message' => 'OK',
            'note' => 'Kurs hanya sebagai informasi, bukan saran keuangan.',
        ]);
    }

    /** GET weather/places?q=Bandung : any country / city / district / village / address worldwide. */
    public function weatherPlaces(Request $request, GeocodingService $geocoding): JsonResponse
    {
        $q = $request->validate(['q' => ['required', 'string', 'min:2', 'max:150']])['q'];

        try {
            $places = $geocoding->places($q);
        } catch (ExternalServiceException $e) {
            return response()->json(['message' => $e->getMessage()], 503);
        }

        return response()->json(['data' => $places, 'message' => $places === [] ? 'Tempat yang dicari tidak ditemukan.' : 'OK']);
    }

    /** GET weather/forecast?lat=..&lng=..&name=..&refresh=1 : current + hourly (48 h) + 7-day forecast for any point. */
    public function weatherForecast(Request $request, WeatherService $weather, GeocodingService $geocoding): JsonResponse
    {
        $v = $request->validate([
            'lat' => ['required', 'numeric', 'between:-90,90'], 'lng' => ['required', 'numeric', 'between:-180,180'],
            'name' => ['nullable', 'string', 'max:200'], 'refresh' => ['nullable', 'boolean'],
        ]);

        try {
            $data = $weather->forecast((float) $v['lat'], (float) $v['lng'], (bool) ($v['refresh'] ?? false));
        } catch (ExternalServiceException $e) {
            return response()->json(['message' => $e->getMessage()], 503);
        }
        if ($data === null) {
            return response()->json(['data' => null, 'message' => 'Data cuaca untuk posisi ini tidak tersedia.']);
        }

        $data['place'] = $v['name'] ?? $geocoding->reverse((float) $v['lat'], (float) $v['lng']);

        return response()->json(['data' => $data, 'message' => 'OK', 'note' => 'Data prakiraan nyata dari Open-Meteo. Hanya sebagai informasi; tidak dipakai untuk memprediksi keterlambatan.']);
    }
}
