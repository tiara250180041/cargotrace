<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreLocationRequest;
use App\Http\Resources\LocationResource;
use App\Models\Location;
use App\Services\AuditLogger;
use Illuminate\Http\JsonResponse;

class LocationController extends Controller
{
    public function index()
    {
        return LocationResource::collection(Location::orderBy('name')->paginate(50));
    }

    public function store(StoreLocationRequest $request, AuditLogger $audit): JsonResponse
    {
        $location = Location::create($request->validated());
        $audit->log($request->user(), 'location.created', $location, null, $location->only(['name', 'city', 'country']));

        return (new LocationResource($location))->response()->setStatusCode(201);
    }
}
