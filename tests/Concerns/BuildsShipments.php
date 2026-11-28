<?php

namespace Tests\Concerns;

use App\Models\Carrier;
use App\Models\Location;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

trait BuildsShipments
{
    protected function actingAsRole(string $role): User
    {
        $user = User::factory()->{$role}()->create();
        Sanctum::actingAs($user);

        return $user;
    }

    /** A valid POST /api/shipments body (override any field). */
    protected function shipmentPayload(array $override = []): array
    {
        return array_merge([
            'customer_id' => User::factory()->customer()->create()->id,
            'carrier_id' => Carrier::factory()->create()->id,
            'origin_id' => Location::factory()->create()->id,
            'destination_id' => Location::factory()->create()->id,
            'cargo_type' => 'CONTAINER',
            'weight_kg' => 1500.5,
            'volume_cbm' => 20,
            'expected_departure_at' => now()->addDay()->format('Y-m-d H:i:s'),
            'expected_arrival_at' => now()->addDays(15)->format('Y-m-d H:i:s'),
            'items' => [['description' => 'Boxes of tea', 'quantity' => 3, 'weight_kg' => 100]],
        ], $override);
    }
}
