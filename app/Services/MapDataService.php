<?php

namespace App\Services;

use App\Models\Location;
use App\Models\Shipment;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Data for the interactive maps (dashboard, shipment detail, locations page).
 * "Live position" = the latest valid tracking event with coordinates (origin until the first position update).
 * The browser polls this data every ~20 seconds, so a new tracking event moves the vehicle on the map.
 */
class MapDataService
{
    public const ACTIVE_LIMIT = 150;

    /** @return array{locations: Collection, shipments: Collection, server_time: string} */
    public function overview(User $user): array
    {
        return [
            'locations' => $this->locations(),
            'shipments' => $this->activeShipments($user),
            'server_time' => now()->format('H:i:s'),
        ];
    }

    /** EVERY row of the locations table (ports, airports, warehouses, cities). */
    public function locations(): Collection
    {
        return Location::query()->orderBy('name')->get()->map(fn (Location $l) => [
            'id' => $l->id,
            'name' => $l->name,
            'city' => $l->city,
            'country' => $l->country,
            'type' => $l->type,
            'lat' => $l->latitude,
            'lng' => $l->longitude,
        ])->values();
    }

    /** Shipments that are still moving or waiting (not delivered / cancelled), visible to this user. */
    public function activeShipments(User $user): Collection
    {
        return Shipment::query()->visibleTo($user)
            ->whereNotIn('current_status', ['DELIVERED', 'CANCELLED'])
            ->with(['origin', 'destination', 'latestPositionEvent.location'])
            ->orderByDesc('id')->limit(self::ACTIVE_LIMIT)->get()
            ->map(fn (Shipment $s) => $this->point($s))->values();
    }

    /** @return array<string, mixed> */
    public function point(Shipment $s): array
    {
        $s->loadMissing(['origin', 'destination', 'latestPositionEvent.location']);
        $event = $s->latestPositionEvent;
        $mode = $s->transport_mode;
        $eta = $s->estimated_arrival_at ?? $s->expected_arrival_at;

        // Delivered shipments sit at the destination; no position yet -> still at the origin.
        $lat = $event?->latitude ?? $s->origin->latitude;
        $lng = $event?->longitude ?? $s->origin->longitude;
        if ($s->current_status->value === 'DELIVERED') {
            [$lat, $lng] = [$s->destination->latitude, $s->destination->longitude];
        }

        return [
            'id' => $s->id,
            'number' => $s->shipment_number,
            'url' => route('shipments.show', $s),
            'mode' => $mode->value,
            'mode_label' => $mode->label(),
            'icon' => $mode->icon(),
            'color' => $mode->color(),
            'status' => $s->current_status->label(),
            'delayed' => (bool) $s->is_delayed && ! $s->current_status->isTerminal(),
            'lat' => (float) $lat,
            'lng' => (float) $lng,
            'where' => $event?->location?->name ?? ($event ? 'Dalam perjalanan' : $s->origin->name),
            'updated' => $event?->occurred_at?->format('Y-m-d H:i') ?? $s->created_at?->format('Y-m-d H:i'),
            'eta' => $eta?->format('Y-m-d H:i'),
            'origin' => ['lat' => $s->origin->latitude, 'lng' => $s->origin->longitude, 'name' => $s->origin->name],
            'destination' => ['lat' => $s->destination->latitude, 'lng' => $s->destination->longitude, 'name' => $s->destination->name],
        ];
    }
}
