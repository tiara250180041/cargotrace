<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Shipment;
use App\Services\ExternalServiceException;
use App\Services\GeocodingService;
use App\Services\MapDataService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/** JSON used by the maps (also available to API clients). */
class MapController extends Controller
{
    /** GET map/data : all Locations + active shipments with their live position (polled by the dashboard map). */
    public function data(Request $request, MapDataService $map): JsonResponse
    {
        return response()->json(['data' => $map->overview($request->user()), 'message' => 'OK']);
    }

    /** GET shipments/{shipment}/position : live position of one shipment (polled by the shipment map). */
    public function position(Shipment $shipment, MapDataService $map): JsonResponse
    {
        Gate::authorize('view', $shipment);

        return response()->json(['data' => $map->point($shipment), 'server_time' => now()->format('H:i:s'), 'message' => 'OK']);
    }

    /** GET map/search?q=Rotterdam : places by name/address (OpenStreetMap Nominatim) + matching saved Locations. */
    public function search(Request $request, GeocodingService $geocoding, MapDataService $map): JsonResponse
    {
        $q = $request->validate(['q' => ['required', 'string', 'min:2', 'max:150']])['q'];
        $needle = mb_strtolower($q);

        $locations = $map->locations()->filter(fn ($l) => str_contains(mb_strtolower($l['name'].' '.$l['city'].' '.$l['country'].' '.$l['type']), $needle))
            ->take(8)->values();

        $places = [];
        $error = null;
        try {
            $places = $geocoding->search($q);
        } catch (ExternalServiceException $e) {
            $error = $e->getMessage();   // saved locations are still returned
        }

        return response()->json(['data' => ['locations' => $locations, 'places' => $places, 'places_error' => $error], 'message' => 'OK']);
    }
}
