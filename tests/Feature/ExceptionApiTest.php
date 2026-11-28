<?php

namespace Tests\Feature;

use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\BuildsShipments;
use Tests\TestCase;

class ExceptionApiTest extends TestCase
{
    use BuildsShipments, RefreshDatabase;

    private function payload(array $o = []): array
    {
        return array_merge(['type' => 'CUSTOMS_HOLD', 'severity' => 'HIGH', 'description' => 'Documents requested.'], $o);
    }

    public function test_operator_can_report_an_exception(): void
    {
        $shipment = Shipment::factory()->inTransit()->create();
        $this->actingAsRole('operator');

        $this->postJson("/api/shipments/{$shipment->id}/exceptions", $this->payload())
            ->assertCreated()->assertJsonPath('data.status', 'OPEN')->assertJsonPath('data.type', 'CUSTOMS_HOLD');

        $this->assertDatabaseHas('tracking_events', ['shipment_id' => $shipment->id, 'is_exception' => true, 'event_type' => 'EXCEPTION']);
        $this->assertDatabaseHas('notifications', ['user_id' => $shipment->customer_id, 'type' => 'exception_opened']);
        $this->assertDatabaseHas('audit_logs', ['action' => 'exception.created']);
    }

    public function test_exception_validation(): void
    {
        $shipment = Shipment::factory()->create();
        $this->actingAsRole('operator');

        $this->postJson("/api/shipments/{$shipment->id}/exceptions", $this->payload(['type' => 'ALIENS']))->assertStatus(422)->assertJsonValidationErrors('type');
        $this->postJson("/api/shipments/{$shipment->id}/exceptions", $this->payload(['severity' => 'EXTREME']))->assertStatus(422)->assertJsonValidationErrors('severity');
    }

    public function test_status_flow_and_resolution_time(): void
    {
        $exception = ShipmentException::factory()->create();
        $this->actingAsRole('operator');

        $this->patchJson("/api/exceptions/{$exception->id}", ['status' => 'INVESTIGATING'])->assertOk()->assertJsonPath('data.status', 'INVESTIGATING');
        $this->patchJson("/api/exceptions/{$exception->id}", ['status' => 'RESOLVED', 'resolution_note' => 'Cleared.'])
            ->assertOk()->assertJsonPath('data.status', 'RESOLVED');

        $fresh = $exception->fresh();
        $this->assertNotNull($fresh->resolved_at);
        $this->assertNotNull($fresh->resolved_by);
        $this->assertDatabaseHas('notifications', ['type' => 'exception_resolved']);

        // RESOLVED is final
        $this->patchJson("/api/exceptions/{$exception->id}", ['status' => 'OPEN'])->assertStatus(422);
    }

    public function test_customer_can_read_own_exceptions_but_not_change_them(): void
    {
        $me = User::factory()->customer()->create();
        $shipment = Shipment::factory()->create(['customer_id' => $me->id]);
        $exception = ShipmentException::factory()->create(['shipment_id' => $shipment->id]);
        $foreign = ShipmentException::factory()->create();
        Sanctum::actingAs($me);

        $this->getJson("/api/shipments/{$shipment->id}/exceptions")->assertOk()->assertJsonCount(1, 'data');
        $this->getJson("/api/shipments/{$foreign->shipment_id}/exceptions")->assertForbidden();
        $this->postJson("/api/shipments/{$shipment->id}/exceptions", $this->payload())->assertForbidden();
        $this->patchJson("/api/exceptions/{$exception->id}", ['status' => 'RESOLVED'])->assertForbidden();
    }
}
