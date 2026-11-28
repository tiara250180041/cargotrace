<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\TrackingEvent */
class TrackingEventResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'shipment_id' => $this->shipment_id,
            'event_type' => $this->event_type,
            'status' => $this->status->value,
            'is_exception' => $this->is_exception,
            'occurred_at' => $this->occurred_at,
            'latitude' => $this->latitude,
            'longitude' => $this->longitude,
            'description' => $this->description,
            'location' => new LocationResource($this->whenLoaded('location')),
            'created_by' => $this->whenLoaded('user', fn () => $this->user?->name),
        ];
    }
}
