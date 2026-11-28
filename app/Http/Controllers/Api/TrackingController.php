<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreTrackingEventRequest;
use App\Http\Resources\TrackingEventResource;
use App\Models\Shipment;
use App\Services\TrackingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;

class TrackingController extends Controller
{
    public function __construct(private readonly TrackingService $tracking) {}

    /** Timeline in chronological order (oldest first). */
    public function index(Shipment $shipment)
    {
        Gate::authorize('view', $shipment);

        return TrackingEventResource::collection(
            $shipment->trackingEvents()->with(['location', 'user'])->get()
        );
    }

    public function store(StoreTrackingEventRequest $request, Shipment $shipment): JsonResponse
    {
        Gate::authorize('addTracking', $shipment);

        $event = $this->tracking->addEvent($shipment, $request->validated(), $request->user());

        return (new TrackingEventResource($event->load(['location', 'user'])))
            ->response()->setStatusCode(201);
    }
}
