<?php

namespace Tests\Feature;

use App\Models\Shipment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\BuildsShipments;
use Tests\TestCase;

class ShipmentApiTest extends TestCase
{
    use BuildsShipments, RefreshDatabase;

    public function test_operator_can_create_a_shipment(): void
    {
        $this->actingAsRole('operator');

        $response = $this->postJson('/api/shipments', $this->shipmentPayload());

        $response->assertCreated()
            ->assertJsonPath('data.status', 'CREATED')
            ->assertJsonPath('data.delay.is_delayed', false);
        $this->assertMatchesRegularExpression('/^SHP-\d{4}-\d{6}$/', $response->json('data.shipment_number'));
        $this->assertDatabaseCount('tracking_events', 1); // initial CREATED event
        $this->assertDatabaseHas('audit_logs', ['action' => 'shipment.created']);
        $this->assertDatabaseHas('notifications', ['type' => 'shipment_created']);
    }

    public function test_validation_errors_return_422(): void
    {
        $this->actingAsRole('operator');

        $this->postJson('/api/shipments', [])->assertStatus(422)
            ->assertJsonValidationErrors(['customer_id', 'carrier_id', 'origin_id', 'destination_id', 'cargo_type', 'weight_kg']);
    }

    public function test_arrival_must_be_after_departure_and_locations_must_differ(): void
    {
        $this->actingAsRole('operator');
        $payload = $this->shipmentPayload([
            'expected_departure_at' => now()->addDays(5)->format('Y-m-d H:i:s'),
            'expected_arrival_at' => now()->addDays(2)->format('Y-m-d H:i:s'),
        ]);
        $payload['destination_id'] = $payload['origin_id'];

        $this->postJson('/api/shipments', $payload)->assertStatus(422)
            ->assertJsonValidationErrors(['expected_arrival_at', 'destination_id']);
    }

    public function test_customer_cannot_create_a_shipment(): void
    {
        $this->actingAsRole('customer');

        $this->postJson('/api/shipments', $this->shipmentPayload())->assertForbidden();
        $this->assertDatabaseCount('shipments', 0);
    }

    public function test_client_cannot_forge_protected_fields(): void
    {
        $this->actingAsRole('operator');

        $response = $this->postJson('/api/shipments', $this->shipmentPayload([
            'shipment_number' => 'HACKED', 'current_status' => 'DELIVERED', 'is_delayed' => true, 'created_by' => 999,
        ]))->assertCreated();

        $this->assertSame('CREATED', $response->json('data.status'));
        $this->assertNotSame('HACKED', $response->json('data.shipment_number'));
    }

    public function test_customer_only_sees_own_shipments(): void
    {
        $me = User::factory()->customer()->create();
        $mine = Shipment::factory()->create(['customer_id' => $me->id]);
        $others = Shipment::factory()->count(2)->create();
        Sanctum::actingAs($me);

        $response = $this->getJson('/api/shipments')->assertOk();

        $response->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $mine->id);
        $this->getJson('/api/shipments/'.$others[0]->id)->assertForbidden();
    }

    public function test_staff_sees_all_shipments_with_pagination(): void
    {
        Shipment::factory()->count(12)->create();
        $this->actingAsRole('operator');

        $this->getJson('/api/shipments?per_page=5')->assertOk()
            ->assertJsonCount(5, 'data')
            ->assertJsonPath('meta.total', 12)
            ->assertJsonStructure(['data', 'links', 'meta' => ['current_page', 'last_page', 'per_page', 'total']]);
    }

    public function test_search_filter_and_sort(): void
    {
        $a = Shipment::factory()->create(['shipment_number' => 'SHP-2026-000001', 'is_delayed' => true, 'delay_minutes' => 60]);
        $b = Shipment::factory()->inTransit()->create(['shipment_number' => 'SHP-2026-000002']);
        $this->actingAsRole('admin');

        $this->getJson('/api/shipments?q=000002')->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $b->id);
        $this->getJson('/api/shipments?status=IN_TRANSIT')->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $b->id);
        $this->getJson('/api/shipments?delayed=yes')->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $a->id);
        $this->getJson('/api/shipments?sort=shipment_number&dir=asc')->assertJsonPath('data.0.id', $a->id);
        $this->getJson('/api/shipments?status=BOGUS')->assertStatus(422);
        $this->getJson('/api/shipments?sort=password')->assertStatus(422); // sort column whitelist
    }

    public function test_search_is_safe_against_sql_injection(): void
    {
        Shipment::factory()->count(2)->create();
        $this->actingAsRole('admin');

        $this->getJson('/api/shipments?q='.urlencode("' OR 1=1 --"))->assertOk()->assertJsonCount(0, 'data');
    }

    public function test_show_includes_delay_reason(): void
    {
        $shipment = Shipment::factory()->inTransit()->withEta(now()->addDays(12))->create();
        $this->actingAsRole('operator');

        $this->getJson('/api/shipments/'.$shipment->id)->assertOk()
            ->assertJsonPath('data.delay.is_delayed', true)
            ->assertJsonStructure(['data' => ['delay' => ['reason', 'values', 'severity']]]);
    }

    public function test_operator_can_update_but_status_is_not_editable(): void
    {
        $shipment = Shipment::factory()->create();
        $this->actingAsRole('operator');

        $this->patchJson('/api/shipments/'.$shipment->id, ['cargo_type' => 'FRAGILE', 'current_status' => 'DELIVERED'])
            ->assertOk()->assertJsonPath('data.cargo_type', 'FRAGILE')->assertJsonPath('data.status', 'CREATED');
        $this->assertDatabaseHas('audit_logs', ['action' => 'shipment.updated']);
    }

    public function test_updating_eta_recalculates_delay(): void
    {
        $shipment = Shipment::factory()->inTransit()->create();
        $this->actingAsRole('operator');

        $this->putJson('/api/shipments/'.$shipment->id, ['estimated_arrival_at' => now()->addDays(10)->addHours(30)->format('Y-m-d H:i:s')])
            ->assertOk()->assertJsonPath('data.delay.is_delayed', true)->assertJsonPath('data.delay.severity', 'HIGH');
        $this->assertTrue($shipment->fresh()->is_delayed);
    }

    public function test_operator_cannot_update_a_delivered_shipment_but_admin_can(): void
    {
        $shipment = Shipment::factory()->status(\App\Enums\ShipmentStatus::DELIVERED)->create();

        $this->actingAsRole('operator');
        $this->patchJson('/api/shipments/'.$shipment->id, ['cargo_type' => 'BULK'])->assertForbidden();

        $this->actingAsRole('admin');
        $this->patchJson('/api/shipments/'.$shipment->id, ['cargo_type' => 'BULK'])->assertOk();
    }

    public function test_only_admin_can_delete(): void
    {
        $shipment = Shipment::factory()->create();

        $this->actingAsRole('operator');
        $this->deleteJson('/api/shipments/'.$shipment->id)->assertForbidden();

        $this->actingAsRole('admin');
        $this->deleteJson('/api/shipments/'.$shipment->id)->assertOk();
        $this->assertSoftDeleted($shipment);
        $this->getJson('/api/shipments/'.$shipment->id)->assertNotFound();
    }

    public function test_unknown_shipment_returns_clean_404_json(): void
    {
        $this->actingAsRole('admin');

        $this->getJson('/api/shipments/999999')->assertNotFound()
            ->assertExactJson(['message' => 'Resource not found.']);
    }

    public function test_carriers_and_locations_permissions(): void
    {
        $this->actingAsRole('customer');
        $this->getJson('/api/carriers')->assertForbidden();

        $this->actingAsRole('operator');
        $this->getJson('/api/carriers')->assertOk();
        $this->postJson('/api/carriers', ['name' => 'X', 'code' => 'XX'])->assertForbidden();

        $this->actingAsRole('admin');
        $this->postJson('/api/carriers', ['name' => 'Blue Line', 'code' => 'BLUE'])->assertCreated();
        $this->postJson('/api/carriers', ['name' => 'Dup', 'code' => 'BLUE'])->assertStatus(422);
        $this->postJson('/api/locations', [
            'name' => 'Port Test', 'city' => 'Test', 'country' => 'Nowhere', 'type' => 'PORT', 'latitude' => 12.5, 'longitude' => 99.1,
        ])->assertCreated();
        $this->postJson('/api/locations', [
            'name' => 'Bad', 'city' => 'Test', 'country' => 'Nowhere', 'type' => 'PORT', 'latitude' => 120, 'longitude' => 99.1,
        ])->assertStatus(422)->assertJsonValidationErrors('latitude');
    }
}
