<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\Concerns\BuildsShipments;
use Tests\TestCase;

/** Weather for any place on Earth: search, full forecast (current + hourly + 7 days). External APIs are faked. */
class WeatherExplorerTest extends TestCase
{
    use BuildsShipments, RefreshDatabase;

    private function forecastBody(): array
    {
        $hours = [];
        $codes = [];
        for ($i = 0; $i < 72; $i++) {
            $hours[] = now()->startOfDay()->addHours($i)->format('Y-m-d\TH:i');
        }
        $n = count($hours);

        return [
            'latitude' => -6.2, 'longitude' => 106.8, 'elevation' => 8, 'timezone' => 'Asia/Jakarta',
            'current' => ['time' => now()->format('Y-m-d\TH:00'), 'is_day' => 1, 'temperature_2m' => 31.2, 'apparent_temperature' => 36.0, 'relative_humidity_2m' => 70,
                'precipitation' => 0.4, 'weather_code' => 61, 'cloud_cover' => 80, 'pressure_msl' => 1008.5, 'surface_pressure' => 1007.1, 'wind_speed_10m' => 12.5, 'wind_direction_10m' => 135, 'wind_gusts_10m' => 25],
            'hourly' => ['time' => $hours, 'temperature_2m' => array_fill(0, $n, 30), 'relative_humidity_2m' => array_fill(0, $n, 70), 'precipitation_probability' => array_fill(0, $n, 40),
                'precipitation' => array_fill(0, $n, 0.1), 'weather_code' => array_fill(0, $n, 3), 'wind_speed_10m' => array_fill(0, $n, 10), 'wind_direction_10m' => array_fill(0, $n, 90), 'is_day' => array_fill(0, $n, 1)],
            'daily' => ['time' => array_map(fn ($i) => now()->addDays($i)->toDateString(), range(0, 6)), 'weather_code' => array_fill(0, 7, 95), 'temperature_2m_max' => array_fill(0, 7, 33), 'temperature_2m_min' => array_fill(0, 7, 25),
                'precipitation_sum' => array_fill(0, 7, 5), 'precipitation_probability_max' => array_fill(0, 7, 60), 'wind_speed_10m_max' => array_fill(0, 7, 20), 'wind_direction_10m_dominant' => array_fill(0, 7, 200),
                'sunrise' => array_fill(0, 7, now()->toDateString().'T05:50'), 'sunset' => array_fill(0, 7, now()->toDateString().'T18:00'), 'uv_index_max' => array_fill(0, 7, 9)],
        ];
    }

    public function test_forecast_has_everything_the_page_shows(): void
    {
        Cache::flush();
        Http::fake(['api.open-meteo.com/*' => Http::response($this->forecastBody())]);
        $this->actingAsRole('customer');

        $r = $this->getJson('/api/weather/forecast?lat=-6.2&lng=106.8&name=Jakarta')->assertOk()
            ->assertJsonPath('data.place', 'Jakarta')
            ->assertJsonPath('data.current.temperature_c', 31.2)->assertJsonPath('data.current.humidity', 70)
            ->assertJsonPath('data.current.pressure_hpa', 1008.5)->assertJsonPath('data.current.wind_kmh', 12.5)
            ->assertJsonPath('data.current.wind_direction', 'TG')->assertJsonPath('data.current.precipitation_mm', 0.4)
            ->assertJsonPath('data.current.description', 'Hujan ringan')
            ->assertJsonCount(7, 'data.daily')->assertJsonPath('data.daily.0.description', 'Badai petir');
        $this->assertGreaterThanOrEqual(24, count($r->json('data.hourly')));
        $this->assertLessThanOrEqual(48, count($r->json('data.hourly')));
    }

    public function test_forecast_for_a_clicked_point_uses_reverse_geocoding_and_survives_its_failure(): void
    {
        Cache::flush();
        Http::fake([
            'api.open-meteo.com/*' => Http::response($this->forecastBody()),
            'nominatim.openstreetmap.org/reverse*' => Http::response(['display_name' => 'Jl. Sudirman, Jakarta']),
        ]);
        $this->actingAsRole('operator');
        $this->getJson('/api/weather/forecast?lat=-6.2&lng=106.8')->assertOk()->assertJsonPath('data.place', 'Jl. Sudirman, Jakarta');
    }

    public function test_forecast_falls_back_to_coordinates_when_reverse_geocoding_fails(): void
    {
        Cache::flush();
        Http::fake(['api.open-meteo.com/*' => Http::response($this->forecastBody()), 'nominatim.openstreetmap.org/*' => Http::response('x', 500)]);
        $this->actingAsRole('operator');
        $this->getJson('/api/weather/forecast?lat=-6.2&lng=106.8')->assertOk()->assertJsonPath('data.place', '-6.2000, 106.8000');
    }

    public function test_forecast_validation_and_failures(): void
    {
        $this->actingAsRole('customer');
        $this->getJson('/api/weather/forecast?lat=999&lng=1')->assertStatus(422);
        $this->getJson('/api/weather/forecast')->assertStatus(422);
        Cache::flush();
        Http::fake(['api.open-meteo.com/*' => Http::response('boom', 500)]);
        $this->getJson('/api/weather/forecast?lat=1&lng=1')->assertStatus(503)->assertJsonMissingPath('exception');
    }

    public function test_place_search_merges_villages_and_addresses_and_tolerates_one_failing(): void
    {
        Http::fake([
            'geocoding-api.open-meteo.com/*' => Http::response(['results' => [['name' => 'Cibiru', 'latitude' => -6.93, 'longitude' => 107.72, 'admin1' => 'West Java', 'country' => 'Indonesia', 'country_code' => 'ID', 'feature_code' => 'PPL']]]),
            'nominatim.openstreetmap.org/search*' => Http::response([['display_name' => 'Jalan Cibiru Wetan, Bandung', 'lat' => '-6.9', 'lon' => '107.7', 'boundingbox' => ['-6.91', '-6.89', '107.69', '107.71']]]),
        ]);
        $this->actingAsRole('customer');
        $this->getJson('/api/weather/places?q=Cibiru')->assertOk()->assertJsonCount(2, 'data')->assertJsonPath('data.0.label', 'Cibiru, West Java, Indonesia')->assertJsonPath('data.1.kind', 'address');
    }

    public function test_place_search_works_when_only_one_provider_is_up(): void
    {
        Http::fake(['geocoding-api.open-meteo.com/*' => Http::response('x', 500), 'nominatim.openstreetmap.org/search*' => Http::response([['display_name' => 'Somewhere', 'lat' => '1', 'lon' => '2']])]);
        $this->actingAsRole('customer');
        $this->getJson('/api/weather/places?q=Somewhere')->assertOk()->assertJsonCount(1, 'data');
    }

    public function test_place_search_reports_503_when_all_providers_are_down_and_validates(): void
    {
        Http::fake(['*' => Http::response('x', 500)]);
        $this->actingAsRole('customer');
        $this->getJson('/api/weather/places?q=Nowhere')->assertStatus(503);
        $this->getJson('/api/weather/places?q=a')->assertStatus(422);
    }

    public function test_weather_page_has_explorer_and_requires_login(): void
    {
        $this->get('/tools')->assertRedirect('/login');
        $this->actingAsRoleSession();
        $this->get('/tools')->assertOk()->assertSee('Cuaca di mana saja di dunia')->assertSee('wx-explorer', false)->assertSee('js/weather.js', false)->assertSee('data-lat', false);
    }

    private function actingAsRoleSession(): void
    {
        $this->actingAs(\App\Models\User::factory()->customer()->create());
    }

    public function test_describe_and_compass_helpers(): void
    {
        $this->assertSame(['Badai petir', '⛈️'], \App\Services\WeatherService::describe(95));
        $this->assertSame('Tidak diketahui', \App\Services\WeatherService::describe(1234)[0]);
        $this->assertSame('U', \App\Services\WeatherService::compass(359));
        $this->assertSame('T', \App\Services\WeatherService::compass(90));
        $this->assertSame('BD', \App\Services\WeatherService::compass(225));
    }
}
