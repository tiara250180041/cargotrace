<?php

namespace Database\Factories;

use App\Enums\ShipmentStatus;
use App\Enums\TransportMode;
use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Carbon;

/** @extends Factory<Shipment> */
class ShipmentFactory extends Factory
{
    protected $model = Shipment::class;

    public function definition(): array
    {
        return [
            'shipment_number' => 'CT-'.str_pad((string) fake()->unique()->numberBetween(1, 999999), 6, '0', STR_PAD_LEFT),
            'reference_number' => null,
            'customer_id' => User::factory()->customer(),
            'carrier_id' => Carrier::factory(),
            'origin_id' => Location::factory(),
            'destination_id' => Location::factory(),
            'created_by' => User::factory()->operator(),
            'transport_mode' => TransportMode::SEA,
            'cargo_type' => 'CONTAINER',
            'weight_kg' => fake()->randomFloat(2, 500, 20000),
            'volume_cbm' => fake()->randomFloat(2, 5, 60),
            'expected_departure_at' => now()->addDay(),
            'expected_arrival_at' => now()->addDays(15),
            'estimated_arrival_at' => null,
            'current_status' => ShipmentStatus::CREATED,
            'is_delayed' => false,
            'delay_minutes' => 0,
            'delay_severity' => null,
        ];
    }

    public function status(ShipmentStatus $status): static
    {
        return $this->state(['current_status' => $status]);
    }

    public function inTransit(): static
    {
        return $this->state([
            'current_status' => ShipmentStatus::IN_TRANSIT,
            'expected_departure_at' => now()->subDays(5),
            'expected_arrival_at' => now()->addDays(10),
        ]);
    }

    public function withEta(Carbon $eta): static
    {
        return $this->state(['estimated_arrival_at' => $eta]);
    }
}
