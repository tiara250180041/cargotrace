<?php

namespace Tests\Feature;

use App\Enums\ShipmentStatus;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\BuildsShipments;
use Tests\TestCase;

class TrackingApiTest extends TestCase
{
    use BuildsShipments, RefreshDatabase;

    public function test_valid_transition_updates_status_and_writes_event(): void
    {
        $shipment = Shipment::factory()->create();
        $operator = $this->actingAsRole('operator');

        $this->postJson("/api/shipments/{$shipment->id}/tracking", ['status' => 'BOOKED'])
            ->assertCreated()->assertJsonPath('data.status', 'BOOKED')->assertJsonPath('data.event_type', 'STATUS_CHANGE');

        $this->assertSame(ShipmentStatus::BOOKED, $shipment->fresh()->current_status);
        $this->assertDatabaseHas('tracking_events', ['shipment_id' => $shipment->id, 'user_id' => $operator->id]);
        $this->assertDatabaseHas('notifications', ['user_id' => $shipment->customer_id, 'type' => 'status_changed']);
    }

    public function test_invalid_status_transition_is_rejected(): void
    {
        $shipment = Shipment::factory()->create(); // CREATED
        $this->actingAsRole('operator');

        $this->postJson("/api/shipments/{$shipment->id}/tracking", ['status' => 'DELIVERED'])
            ->assertStatus(422)->assertJsonValidationErrors('status');

        $this->assertSame(ShipmentStatus::CREATED, $shipment->fresh()->current_status);
        $this->assertDatabaseCount('tracking_events', 0);
    }

    public function test_unknown_status_value_is_rejected(): void
    {
        $shipment = Shipment::factory()->create();
        $this->actingAsRole('operator');

        $this->postJson("/api/shipments/{$shipment->id}/tracking", ['status' => 'TELEPORTED'])->assertStatus(422);
    }

    public function test_terminal_status_cannot_be_changed(): void
    {
        $delivered = Shipment::factory()->status(ShipmentStatus::DELIVERED)->create();
        $this->actingAsRole('admin');

        foreach (['CREATED', 'IN_TRANSIT', 'DELIVERED'] as $status) {
            $this->postJson("/api/shipments/{$delivered->id}/tracking", ['status' => $status])->assertStatus(422);
        }
        $this->assertSame(ShipmentStatus::DELIVERED, $delivered->fresh()->current_status);
    }

    public function test_full_lifecycle_keeps_history_and_timeline_is_chronological(): void
    {
        $shipment = Shipment::factory()->create();
        $location = Location::factory()->create(['latitude' => 1.5, 'longitude' => 103.7]);
        $this->actingAsRole('operator');
        $url = "/api/shipments/{$shipment->id}/tracking";

        $steps = [
            ['status' => 'BOOKED', 'occurred_at' => now()->subHours(10)->format('Y-m-d H:i:s')],
            ['status' => 'PICKED_UP', 'occurred_at' => now()->subHours(8)->format('Y-m-d H:i:s')],
            ['status' => 'IN_TRANSIT', 'occurred_at' => now()->subHours(6)->format('Y-m-d H:i:s')],
            ['status' => 'IN_TRANSIT', 'occurred_at' => now()->subHours(4)->format('Y-m-d H:i:s'), 'location_id' => $location->id],
            ['status' => 'DELIVERED', 'occurred_at' => now()->subHours(1)->format('Y-m-d H:i:s')],
        ];
        foreach ($steps as $step) {
            $this->postJson($url, $step)->assertCreated();
        }

        $timeline = $this->getJson($url)->assertOk()->assertJsonCount(5, 'data');
        $statuses = collect($timeline->json('data'))->pluck('status')->all();
        $this->assertSame(['BOOKED', 'PICKED_UP', 'IN_TRANSIT', 'IN_TRANSIT', 'DELIVERED'], $statuses);
        $this->assertSame('LOCATION_UPDATE', $timeline->json('data.3.event_type'));
        $this->assertEquals(1.5, $timeline->json('data.3.latitude')); // copied from the location
        $this->assertDatabaseCount('tracking_events', 5);             // nothing overwritten
        $this->assertNotNull($shipment->fresh()->actual_arrival_at);
    }

    public function test_event_time_cannot_go_back_before_latest_event(): void
    {
        $shipment = Shipment::factory()->status(ShipmentStatus::PICKED_UP)->create();
        $this->actingAsRole('operator');
        $url = "/api/shipments/{$shipment->id}/tracking";

        $this->postJson($url, ['status' => 'IN_TRANSIT', 'occurred_at' => now()->subHour()->format('Y-m-d H:i:s')])->assertCreated();
        $this->postJson($url, ['status' => 'IN_TRANSIT', 'occurred_at' => now()->subHours(3)->format('Y-m-d H:i:s')])
            ->assertStatus(422)->assertJsonValidationErrors('occurred_at');
    }

    public function test_event_time_cannot_be_in_the_future(): void
    {
        $shipment = Shipment::factory()->create();
        $this->actingAsRole('operator');

        $this->postJson("/api/shipments/{$shipment->id}/tracking", ['status' => 'BOOKED', 'occurred_at' => now()->addDay()->format('Y-m-d H:i:s')])
            ->assertStatus(422)->assertJsonValidationErrors('occurred_at');
    }

    public function test_coordinates_are_validated(): void
    {
        $shipment = Shipment::factory()->status(ShipmentStatus::IN_TRANSIT)->create();
        $this->actingAsRole('operator');
        $url = "/api/shipments/{$shipment->id}/tracking";

        $this->postJson($url, ['status' => 'IN_TRANSIT', 'latitude' => 95, 'longitude' => 10])->assertStatus(422);
        $this->postJson($url, ['status' => 'IN_TRANSIT', 'latitude' => 10])->assertStatus(422)->assertJsonValidationErrors('longitude');
        $this->postJson($url, ['status' => 'IN_TRANSIT', 'latitude' => 10, 'longitude' => 20])->assertCreated();
    }

    public function test_late_delivery_marks_shipment_delayed_with_severity(): void
    {
        Carbon::setTestNow('2026-06-10 12:00:00');
        $shipment = Shipment::factory()->status(ShipmentStatus::IN_TRANSIT)->create([
            'expected_departure_at' => '2026-05-20 00:00:00',
            'expected_arrival_at' => '2026-06-08 12:00:00',
        ]);
        $this->actingAsRole('operator');

        $this->postJson("/api/shipments/{$shipment->id}/tracking", ['status' => 'DELIVERED', 'occurred_at' => '2026-06-10 12:00:00'])->assertCreated();

        $fresh = $shipment->fresh();
        $this->assertTrue($fresh->is_delayed);
        $this->assertSame(2880, $fresh->delay_minutes);
        $this->assertSame('HIGH', $fresh->delay_severity->value);
        $this->assertDatabaseHas('notifications', ['user_id' => $shipment->customer_id, 'type' => 'shipment_delayed']);
    }

    public function test_customer_cannot_add_events_or_see_other_timelines(): void
    {
        $me = User::factory()->customer()->create();
        $mine = Shipment::factory()->create(['customer_id' => $me->id]);
        $other = Shipment::factory()->create();
        Sanctum::actingAs($me);

        $this->postJson("/api/shipments/{$mine->id}/tracking", ['status' => 'BOOKED'])->assertForbidden();
        $this->getJson("/api/shipments/{$mine->id}/tracking")->assertOk();
        $this->getJson("/api/shipments/{$other->id}/tracking")->assertForbidden();
    }

    public function test_email_notification_is_sent_only_when_enabled(): void
    {
        \Illuminate\Support\Facades\Mail::fake();
        $shipment = Shipment::factory()->create();
        $this->actingAsRole('operator');

        config(['cargotrace.email_notifications' => false]);
        $this->postJson("/api/shipments/{$shipment->id}/tracking", ['status' => 'BOOKED'])->assertCreated();
        \Illuminate\Support\Facades\Mail::assertNothingSent();

        config(['cargotrace.email_notifications' => true]);
        $this->postJson("/api/shipments/{$shipment->id}/tracking", ['status' => 'PICKED_UP'])->assertCreated();
        \Illuminate\Support\Facades\Mail::assertSent(\App\Mail\ShipmentNotificationMail::class);
    }
}
