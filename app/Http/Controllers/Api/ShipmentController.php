<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ShipmentFilterRequest;
use App\Http\Requests\StoreShipmentRequest;
use App\Http\Requests\UpdateShipmentRequest;
use App\Http\Resources\ShipmentResource;
use App\Models\Shipment;
use App\Services\ShipmentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;

class ShipmentController extends Controller
{
    private const RELATIONS = ['customer', 'carrier', 'origin', 'destination', 'items', 'latestPositionEvent'];

    public function __construct(private readonly ShipmentService $shipments) {}

    public function index(ShipmentFilterRequest $request)
    {
        Gate::authorize('viewAny', Shipment::class);

        return ShipmentResource::collection(
            $this->shipments->search($request->user(), $request->validated())
        );
    }

    public function store(StoreShipmentRequest $request): JsonResponse
    {
        Gate::authorize('create', Shipment::class);

        $shipment = $this->shipments->create($request->validated(), $request->user());

        return (new ShipmentResource($shipment->load(self::RELATIONS)))
            ->response()->setStatusCode(201);
    }

    public function show(Shipment $shipment): ShipmentResource
    {
        Gate::authorize('view', $shipment);

        return new ShipmentResource($shipment->load(self::RELATIONS));
    }

    public function update(UpdateShipmentRequest $request, Shipment $shipment): ShipmentResource
    {
        Gate::authorize('update', $shipment);

        $shipment = $this->shipments->update($shipment, $request->validated(), $request->user());

        return new ShipmentResource($shipment->load(self::RELATIONS));
    }

    public function destroy(Shipment $shipment): JsonResponse
    {
        Gate::authorize('delete', $shipment);

        $this->shipments->delete($shipment, request()->user());

        return response()->json(['message' => 'Pengiriman berhasil dihapus.']);
    }
}
