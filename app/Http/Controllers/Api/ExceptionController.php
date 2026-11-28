<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreExceptionRequest;
use App\Http\Requests\UpdateExceptionRequest;
use App\Http\Resources\ExceptionResource;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Services\ExceptionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;

class ExceptionController extends Controller
{
    public function __construct(private readonly ExceptionService $exceptions) {}

    public function index(Shipment $shipment)
    {
        Gate::authorize('view', $shipment);

        return ExceptionResource::collection($shipment->exceptions()->get());
    }

    public function store(StoreExceptionRequest $request, Shipment $shipment): JsonResponse
    {
        Gate::authorize('manageExceptions', $shipment);

        $exception = $this->exceptions->create($shipment, $request->validated(), $request->user());

        return (new ExceptionResource($exception))->response()->setStatusCode(201);
    }

    public function update(UpdateExceptionRequest $request, ShipmentException $exception): ExceptionResource
    {
        Gate::authorize('update', $exception);

        return new ExceptionResource(
            $this->exceptions->update($exception, $request->validated(), $request->user())
        );
    }
}
