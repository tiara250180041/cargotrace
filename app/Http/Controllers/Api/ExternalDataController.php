<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Shipment;
use App\Services\ExternalServiceException;
use App\Services\GeocodingService;
use App\Services\WeatherService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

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
            'message' => $results === [] ? 'No matching place was found.' : 'OK',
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
            return response()->json(['data' => null, 'message' => 'This shipment has no known position yet.']);
        }

        try {
            $data = $weather->current((float) $lat, (float) $lng);
        } catch (ExternalServiceException $e) {
            return response()->json(['message' => $e->getMessage()], 503);
        }

        return response()->json([
            'data' => $data,
            'message' => $data === null ? 'No weather data available for this position.' : 'OK',
            'note' => 'Informational only. Weather is not used to predict delays.',
            'position' => ['latitude' => (float) $lat, 'longitude' => (float) $lng],
        ]);
    }
}
