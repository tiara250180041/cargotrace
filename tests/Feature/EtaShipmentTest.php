<?php

namespace Tests\Feature;

use App\Enums\Severity;
use App\Enums\ShipmentStatus;
use App\Models\Shipment;
use App\Services\EtaService;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/** ETA/delay rules applied to Shipment models (no DB writes needed). */
class EtaShipmentTest extends TestCase
{
    private function shipment(ShipmentStatus $status, string $expected, ?string $eta = null, ?string $actual = null): Shipment
    {
        $s = new Shipment;
        $s->current_status = $status;
        $s->expected_arrival_at = Carbon::parse($expected);
        $s->estimated_arrival_at = $eta ? Carbon::parse($eta) : null;
        $s->actual_arrival_at = $actual ? Carbon::parse($actual) : null;

        return $s;
    }

    public function test_in_transit_with_late_eta_is_delayed(): void
    {
        $s = $this->shipment(ShipmentStatus::IN_TRANSIT, '2026-06-10 00:00', '2026-06-10 10:00');

        $result = app(EtaService::class)->apply($s, Carbon::parse('2026-06-05 00:00'));

        $this->assertTrue($s->is_delayed);
        $this->assertSame(600, $s->delay_minutes);
        $this->assertSame(Severity::MEDIUM, $s->delay_severity);
        $this->assertStringContainsString('ETA', $result->reason);
    }

    public function test_in_transit_without_eta_and_before_expected_is_on_time(): void
    {
        $s = $this->shipment(ShipmentStatus::IN_TRANSIT, '2026-06-10 00:00');

        app(EtaService::class)->apply($s, Carbon::parse('2026-06-05 00:00'));

        $this->assertFalse($s->is_delayed);
        $this->assertNull($s->delay_severity);
    }

    public function test_overdue_shipment_becomes_delayed_as_time_passes(): void
    {
        $s = $this->shipment(ShipmentStatus::IN_TRANSIT, '2026-06-10 00:00');

        app(EtaService::class)->apply($s, Carbon::parse('2026-06-12 00:00')); // 2 days past expected

        $this->assertTrue($s->is_delayed);
        $this->assertSame(2880, $s->delay_minutes);
        $this->assertSame(Severity::HIGH, $s->delay_severity);
    }

    public function test_delivered_is_judged_by_actual_arrival(): void
    {
        $late = $this->shipment(ShipmentStatus::DELIVERED, '2026-06-10 00:00', null, '2026-06-10 03:00');
        app(EtaService::class)->apply($late, Carbon::parse('2026-07-01'));
        $this->assertTrue($late->is_delayed);
        $this->assertSame(Severity::LOW, $late->delay_severity);

        $early = $this->shipment(ShipmentStatus::DELIVERED, '2026-06-10 00:00', null, '2026-06-09 20:00');
        app(EtaService::class)->apply($early, Carbon::parse('2026-07-01'));
        $this->assertFalse($early->is_delayed);
    }

    public function test_cancelled_shipments_are_never_delayed(): void
    {
        $s = $this->shipment(ShipmentStatus::CANCELLED, '2026-06-10 00:00');

        app(EtaService::class)->apply($s, Carbon::parse('2026-09-01'));

        $this->assertFalse($s->is_delayed);
    }
}
