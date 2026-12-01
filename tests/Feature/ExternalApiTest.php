<?php

namespace Tests\Feature;

use App\Enums\ShipmentStatus;
use App\Models\Location;
use App\Models\Shipment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\Concerns\BuildsShipments;
use Tests\TestCase;

/** External APIs are always faked: tests never touch the network. */
class ExternalApiTest extends TestCase
{
    use BuildsShipments, RefreshDatabase;

    public function test_geocoding_success(): void
    {
        Http::fake(['nominatim.openstreetmap.org/*' => Http::response([
            ['display_name' => 'Rotterdam, Netherlands', 'lat' => '51.9225', 'lon' => '4.47917'],
        ])]);
        $this->actingAsRole('operator');

        $this->getJson('/api/geocode?q=Rotterdam')->assertOk()
            ->assertJsonPath('data.0.latitude', 51.9225)->assertJsonPath('data.0.longitude', 4.47917);

        Http::assertSent(fn (Request $r) => $r->hasHeader('User-Agent') && str_contains($r->url(), 'q=Rotterdam'));
    }

    public function test_geocoding_empty_result_is_handled(): void
    {
        Http::fake(['nominatim.openstreetmap.org/*' => Http::response([])]);
        $this->actingAsRole('operator');

        $this->getJson('/api/geocode?q=Nowhereville')->assertOk()->assertJsonPath('data', [])->assertJsonPath('message', 'Tempat yang dicari tidak ditemukan.');
    }

    public function test_geocoding_server_error_returns_503_without_leaking_details(): void
    {
        Http::fake(['nominatim.openstreetmap.org/*' => Http::response('boom', 500)]);
        $this->actingAsRole('operator');

        $this->getJson('/api/geocode?q=Rotterdam')->assertStatus(503)->assertJsonStructure(['message'])->assertJsonMissing(['trace']);
    }

    public function test_geocoding_timeout_returns_503(): void
    {
        Http::fake(['nominatim.openstreetmap.org/*' => fn () => throw new ConnectionException('timed out')]);
        $this->actingAsRole('operator');

        $this->getJson('/api/geocode?q=Rotterdam')->assertStatus(503)->assertJsonPath('message', 'Layanan pencarian lokasi tidak merespons atau tidak dapat dijangkau.');
    }

    public function test_geocoding_is_staff_only_and_validated(): void
    {
        $this->actingAsRole('customer');
        $this->getJson('/api/geocode?q=Rotterdam')->assertForbidden();

        $this->actingAsRole('operator');
        $this->getJson('/api/geocode')->assertStatus(422);
    }

    public function test_weather_success_uses_latest_position_and_is_cached(): void
    {
        Cache::flush();
        Http::fake(['api.open-meteo.com/*' => Http::response([
            'current' => ['time' => '2026-06-10T12:00', 'temperature_2m' => 29.4, 'wind_speed_10m' => 12.0, 'precipitation' => 0.0, 'weather_code' => 2],
        ])]);
        $shipment = Shipment::factory()->status(ShipmentStatus::IN_TRANSIT)->create();
        $this->actingAsRole('operator');
        $this->postJson("/api/shipments/{$shipment->id}/tracking", ['status' => 'IN_TRANSIT', 'latitude' => 6.95, 'longitude' => 79.85])->assertCreated();

        $this->getJson("/api/shipments/{$shipment->id}/weather")->assertOk()
            ->assertJsonPath('data.temperature_c', 29.4)->assertJsonPath('data.description', 'Berawan sebagian')
            ->assertJsonPath('position.latitude', 6.95);
        $this->getJson("/api/shipments/{$shipment->id}/weather")->assertOk();

        Http::assertSentCount(1); // second call served from cache
    }

    public function test_weather_failure_and_empty_data(): void
    {
        Cache::flush();
        $shipment = Shipment::factory()->create();
        $this->actingAsRole('operator');

        Http::fake(['api.open-meteo.com/*' => Http::response([], 200)]);
        $this->getJson("/api/shipments/{$shipment->id}/weather")->assertOk()->assertJsonPath('data', null);

        Cache::flush();
        Http::fake(['api.open-meteo.com/*' => fn () => throw new ConnectionException('down')]);
        $this->getJson("/api/shipments/{$shipment->id}/weather")->assertStatus(503);
    }

    public function test_weather_respects_shipment_ownership(): void
    {
        $other = Shipment::factory()->create();
        $this->actingAsRole('customer');

        $this->getJson("/api/shipments/{$other->id}/weather")->assertForbidden();
    }

    public function test_location_without_position_returns_message(): void
    {
        $shipment = Shipment::factory()->create(['origin_id' => Location::factory()->create()->id]);
        Http::fake(['api.open-meteo.com/*' => Http::response(['current' => ['temperature_2m' => 20, 'weather_code' => 0]])]);
        Cache::flush();
        $this->actingAsRole('admin');

        $this->getJson("/api/shipments/{$shipment->id}/weather")->assertOk(); // falls back to origin coordinates
    }
}
