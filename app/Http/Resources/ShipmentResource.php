<?php

namespace App\Http\Resources;

use App\Services\EtaService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\Shipment */
class ShipmentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'shipment_number' => $this->shipment_number,
            'reference_number' => $this->reference_number,
            'status' => $this->current_status->value,
            'transport_mode' => $this->transport_mode->value,
            'transport_mode_label' => $this->transport_mode->label(),
            'cargo_type' => $this->cargo_type,
            'weight_kg' => $this->weight_kg,
            'volume_cbm' => $this->volume_cbm,
            'expected_departure_at' => $this->expected_departure_at,
            'expected_arrival_at' => $this->expected_arrival_at,
            'estimated_arrival_at' => $this->estimated_arrival_at,
            'actual_arrival_at' => $this->actual_arrival_at,
            // ETA/delay result with the reason and the values used.
            'delay' => app(EtaService::class)->assessShipment($this->resource)->toArray(),
            'customer' => new UserResource($this->whenLoaded('customer')),
            'carrier' => new CarrierResource($this->whenLoaded('carrier')),
            'origin' => new LocationResource($this->whenLoaded('origin')),
            'destination' => new LocationResource($this->whenLoaded('destination')),
            'items' => $this->whenLoaded('items', fn () => $this->items->map(fn ($i) => [
                'id' => $i->id,
                'description' => $i->description,
                'quantity' => $i->quantity,
                'weight_kg' => $i->weight_kg,
            ])),
            'current_location' => $this->whenLoaded('latestPositionEvent', fn () => $this->latestPositionEvent ? [
                'latitude' => $this->latestPositionEvent->latitude,
                'longitude' => $this->latestPositionEvent->longitude,
                'as_of' => $this->latestPositionEvent->occurred_at,
            ] : null),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
