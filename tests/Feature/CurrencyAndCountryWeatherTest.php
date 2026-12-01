<?php

namespace Tests\Feature;

use App\Models\Location;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\Concerns\BuildsShipments;
use Tests\TestCase;

/** Currency converter + weather per country. External APIs are always faked. */
class CurrencyAndCountryWeatherTest extends TestCase
{
    use BuildsShipments, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
    }

    public function test_converts_rupiah_to_dollar_and_gives_the_inverse_rate(): void
    {
        Http::fake(['open.er-api.com/*' => Http::response(['result' => 'success', 'time_last_update_utc' => 'Fri, 27 Nov 2026 00:02:31 +0000', 'rates' => ['IDR' => 1, 'USD' => 0.00006]])]);
        $this->actingAsRole('customer');

        $this->getJson('/api/currency?from=IDR&to=USD&amount=1000000')->assertOk()
            ->assertJsonPath('data.from', 'IDR')->assertJsonPath('data.to', 'USD')
            ->assertJsonPath('data.result', 60)
            ->assertJsonPath('data.rate_date', 'Fri, 27 Nov 2026 00:02:31 +0000');
    }

    public function test_converts_dollar_to_rupiah(): void
    {
        Http::fake(['open.er-api.com/*' => Http::response(['result' => 'success', 'time_last_update_utc' => 'Fri, 27 Nov 2026 00:02:31 +0000', 'rates' => ['USD' => 1, 'IDR' => 16000]])]);
        $this->actingAsRole('operator');

        $this->getJson('/api/currency?from=USD&to=IDR&amount=10')->assertOk()
            ->assertJsonPath('data.result', 160000)
            ->assertJsonPath('data.inverse_rate', 1 / 16000);
    }

    public function test_same_currency_needs_no_external_call(): void
    {
        Http::fake();
        $this->actingAsRole('customer');

        $this->getJson('/api/currency?from=USD&to=USD&amount=5')->assertOk()->assertJsonPath('data.result', 5);
        Http::assertNothingSent();
    }

    public function test_currency_validation_and_auth(): void
    {
        $this->getJson('/api/currency?from=IDR&to=USD')->assertStatus(401);

        $this->actingAsRole('customer');
        $this->getJson('/api/currency?from=XXX&to=USD')->assertStatus(422)->assertJsonValidationErrors('from');
        $this->getJson('/api/currency?from=IDR&to=USD&amount=-5')->assertStatus(422)->assertJsonValidationErrors('amount');
    }

    public function test_currency_server_error_returns_503_without_details(): void
    {
        Http::fake(['open.er-api.com/*' => Http::response('boom', 500)]);
        $this->actingAsRole('customer');

        $this->getJson('/api/currency?from=IDR&to=USD')->assertStatus(503)->assertJsonMissing(['trace']);
    }

    public function test_currency_timeout_returns_503(): void
    {
        Http::fake(['open.er-api.com/*' => fn () => throw new ConnectionException('timed out')]);
        $this->actingAsRole('customer');

        $this->getJson('/api/currency?from=IDR&to=USD')->assertStatus(503)
            ->assertJsonPath('message', 'Layanan kurs tidak merespons atau tidak dapat dijangkau.');
    }

    public function test_currency_empty_rate_returns_503(): void
    {
        Http::fake(['open.er-api.com/*' => Http::response(['result' => 'error', 'rates' => []])]);
        $this->actingAsRole('customer');

        $this->getJson('/api/currency?from=IDR&to=USD')->assertStatus(503);
    }

    public function test_location_weather_success(): void
    {
        $loc = Location::factory()->create(['latitude' => 51.92, 'longitude' => 4.48]);
        Http::fake(['api.open-meteo.com/*' => Http::response(['current' => [
            'time' => '2026-11-28T10:00', 'temperature_2m' => 9.5, 'wind_speed_10m' => 20, 'precipitation' => 0.2, 'weather_code' => 61,
        ]])]);
        $this->actingAsRole('customer');

        $this->getJson("/api/locations/{$loc->id}/weather")->assertOk()
            ->assertJsonPath('data.temperature_c', 9.5)->assertJsonPath('data.description', 'Hujan ringan');
    }

    public function test_location_weather_failure_and_unknown_location(): void
    {
        $loc = Location::factory()->create();
        Http::fake(['api.open-meteo.com/*' => Http::response('boom', 500)]);
        $this->actingAsRole('customer');

        $this->getJson("/api/locations/{$loc->id}/weather")->assertStatus(503);
        $this->getJson('/api/locations/99999/weather')->assertStatus(404);
    }

    public function test_weather_and_fx_page_lists_every_country(): void
    {
        $me = \App\Models\User::factory()->customer()->create();
        $res = $this->actingAs($me)->get(route('tools.index'))->assertOk()
            ->assertSee('Konverter mata uang')->assertSee('Indonesia')->assertSee('Belanda')->assertSee('IDR – Rupiah Indonesia', false);

        $this->assertSame(count(config('countries')), substr_count($res->getContent(), 'class="country-card'));
        $this->assertGreaterThan(190, count(config('countries')));
    }

    public function test_countries_dataset_is_consistent(): void
    {
        foreach (config('countries') as $code => [$name, $cur, $curName, $lat, $lng]) {
            $this->assertMatchesRegularExpression('/^[A-Z]{2}$/', $code);
            $this->assertMatchesRegularExpression('/^[A-Z]{3}$/', $cur, "$name currency");
            $this->assertTrue($lat >= -90 && $lat <= 90 && $lng >= -180 && $lng <= 180, "$name coordinates");
            $this->assertNotSame('', $curName);
        }
        $this->assertArrayHasKey('IDR', \App\Services\CurrencyService::supported());
        $this->assertArrayHasKey('USD', \App\Services\CurrencyService::supported());
    }

    public function test_bulk_country_weather_uses_one_request_and_maps_results_by_country(): void
    {
        Http::fake(['api.open-meteo.com/*' => Http::response([
            ['current' => ['time' => 't', 'temperature_2m' => 30.1, 'wind_speed_10m' => 5, 'precipitation' => 0, 'weather_code' => 0]],
            ['current' => ['time' => 't', 'temperature_2m' => 8.2, 'wind_speed_10m' => 15, 'precipitation' => 1.1, 'weather_code' => 63]],
        ])]);
        $this->actingAsRole('customer');

        $this->getJson('/api/weather/countries?codes=ID,NL')->assertOk()
            ->assertJsonPath('data.ID.temperature_c', 30.1)->assertJsonPath('data.ID.description', 'Cerah')
            ->assertJsonPath('data.NL.temperature_c', 8.2)->assertJsonPath('data.NL.description', 'Hujan');
        Http::assertSentCount(1);
    }

    public function test_bulk_country_weather_validation_and_failure(): void
    {
        $this->actingAsRole('customer');
        $this->getJson('/api/weather/countries')->assertStatus(422);
        $this->getJson('/api/weather/countries?codes=ZZ')->assertStatus(422);
        $this->getJson('/api/weather/countries?codes='.implode(',', array_slice(array_keys(config('countries')), 0, 51)))->assertStatus(422);

        Http::fake(['api.open-meteo.com/*' => Http::response('boom', 500)]);
        $this->getJson('/api/weather/countries?codes=ID')->assertStatus(503)->assertJsonMissing(['trace']);
    }

    public function test_rates_for_every_country(): void
    {
        Http::fake(['open.er-api.com/*' => Http::response(['result' => 'success', 'time_last_update_utc' => 'x', 'rates' => ['IDR' => 1, 'USD' => 0.00006, 'EUR' => 0.00005]])]);
        $this->actingAsRole('customer');

        $res = $this->getJson('/api/currency/rates?base=IDR')->assertOk()->assertJsonPath('data.base', 'IDR');
        $rows = collect($res->json('data.rows'));
        $this->assertSame(count(config('countries')), $rows->count());
        $this->assertSame(0.00006, $rows->firstWhere('country_code', 'US')['rate']);
        $this->assertNull($rows->firstWhere('country_code', 'JP')['rate']);   // not in the faked table
        $this->getJson('/api/currency/rates?base=XXX')->assertStatus(422);
    }

    public function test_tools_page_requires_login(): void
    {
        $this->get(route('tools.index'))->assertRedirect(route('login'));
    }
}
