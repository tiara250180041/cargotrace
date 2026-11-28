<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreCarrierRequest;
use App\Http\Resources\CarrierResource;
use App\Models\Carrier;
use App\Services\AuditLogger;
use Illuminate\Http\JsonResponse;

class CarrierController extends Controller
{
    // Route middleware: GET = admin|operator, POST = admin (see routes/api.php)
    public function index()
    {
        return CarrierResource::collection(Carrier::orderBy('name')->paginate(50));
    }

    public function store(StoreCarrierRequest $request, AuditLogger $audit): JsonResponse
    {
        $carrier = Carrier::create($request->validated());
        $audit->log($request->user(), 'carrier.created', $carrier, null, $carrier->only(['name', 'code']));

        return (new CarrierResource($carrier))->response()->setStatusCode(201);
    }
}
