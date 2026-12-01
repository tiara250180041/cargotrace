<?php

namespace Tests\Feature;

use App\Models\Location;
use App\Models\Shipment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\Concerns\BuildsShipments;
use Tests\TestCase;

class TransportMapNewsTest extends TestCase
{
    use BuildsShipments, RefreshDatabase;

    public function test_shipment_defaults_to_sea_and_accepts_air_and_land(): void
    {
        $this->actingAsRole('admin');
        $this->postJson('/api/shipments', $this->shipmentPayload())->assertCreated()->assertJsonPath('data.transport_mode', 'SEA');
        $this->postJson('/api/shipments', $this->shipmentPayload(['transport_mode' => 'AIR']))->assertCreated()->assertJsonPath('data.transport_mode', 'AIR');
        $this->postJson('/api/shipments', $this->shipmentPayload(['transport_mode' => 'LAND']))->assertCreated()->assertJsonPath('data.transport_mode_label', 'Darat (Truk / Motor)');
    }

    public function test_invalid_transport_mode_is_rejected(): void
    {
        $this->actingAsRole('admin');
        $this->postJson('/api/shipments', $this->shipmentPayload(['transport_mode' => 'ROCKET']))->assertStatus(422);
    }

    public function test_shipments_can_be_filtered_by_transport_mode(): void
    {
        Shipment::factory()->create(['transport_mode' => 'AIR']);
        Shipment::factory()->count(2)->create(['transport_mode' => 'SEA']);
        $this->actingAsRole('admin');
        $this->getJson('/api/shipments?transport_mode=AIR')->assertOk()->assertJsonCount(1, 'data');
    }

    public function test_map_data_lists_every_location(): void
    {
        Location::factory()->count(7)->create();
        $this->actingAsRole('operator');
        $this->getJson('/api/map/data')->assertOk()->assertJsonCount(7, 'data.locations');
    }

    public function test_position_is_private_to_the_owner(): void
    {
        $s = Shipment::factory()->inTransit()->create();
        $this->actingAsRole('customer');
        $this->getJson("/api/shipments/{$s->id}/position")->assertForbidden();
        $this->actingAsRole('operator');
        $this->getJson("/api/shipments/{$s->id}/position")->assertOk();
    }

    public function test_map_search_returns_saved_locations_even_when_geocoder_fails(): void
    {
        Location::factory()->create(['name' => 'Port of Rotterdam', 'city' => 'Rotterdam']);
        Http::fake(['*' => Http::response('down', 500)]);
        $this->actingAsRole('operator');
        $this->getJson('/api/map/search?q=Rotterdam')->assertOk()->assertJsonCount(1, 'data.locations');
        $this->getJson('/api/map/search?q=a')->assertStatus(422);
    }

    public function test_pages_render_with_mode_icons_and_animated_login(): void
    {
        $this->seed(\Database\Seeders\DemoSeeder::class);
        $this->get('/login')->assertOk()->assertSee('au-plane', false)->assertSee('au-ship', false)->assertSee('au-truck', false);
        $this->get('/register')->assertOk()->assertSee('au-scene', false);
        $this->actingAs(User::factory()->admin()->create());
        foreach (['/dashboard', '/shipments', '/shipments?transport_mode=AIR', '/tracking', '/locations', '/news', '/tools'] as $u) {
            $this->get($u)->assertOk();
        }
        $this->get('/shipments')->assertSee('✈️')->assertSee('🚢')->assertSee('🚚');
    }

    private function rss(): string
    {
        return '<?xml version="1.0"?><rss version="2.0" xmlns:media="http://search.yahoo.com/mrss/"><channel><title>X</title>'
            .'<item><title>Port strike halts Rotterdam</title><link>https://example.com/a</link><description>&lt;p&gt;Dockers walk out.&lt;/p&gt;</description>'
            .'<pubDate>'.now()->subHour()->toRssString().'</pubDate><media:thumbnail url="https://ichef.bbci.co.uk/news/240/cpsprodpb/x.jpg" width="240" height="135"/></item>'
            .'<item><title>Story without a photo</title><link>https://example.com/nophoto</link><description>No picture here.</description><pubDate>'.now()->subHours(2)->toRssString().'</pubDate></item>'
            .'<item><title>Old story about Mars</title><link>https://example.com/b</link><description>Mars.</description><pubDate>'.now()->subDays(20)->toRssString().'</pubDate><enclosure url="https://img.example/mars.jpg" type="image/jpeg"/></item>'
            .'</channel></rss>';
    }

    private function fakeWeb(): void
    {
        \Illuminate\Support\Facades\Cache::flush();
        Http::fake([
            'example.com/nophoto' => Http::response('<html><head><meta property="og:image" content="https://photos.example/real.jpg"></head></html>'),
            '*' => Http::response($this->rss(), 200),
        ]);
    }

    public function test_news_shows_real_photos_only_and_no_cartoons(): void
    {
        $this->fakeWeb();
        $this->actingAs(User::factory()->customer()->create());

        $this->get('/news')->assertOk()->assertSee('Port strike halts Rotterdam', false)->assertSee('ichef.bbci.co.uk/news/660/', false)
            ->assertSee('photos.example/real.jpg', false)
            ->assertDontSee('images/news/cat-', false)->assertSee('target="_blank"', false);
    }

    public function test_news_search_range_and_date_filters(): void
    {
        $this->actingAs(User::factory()->customer()->create());
        $this->fakeWeb();
        $this->get('/news?q=rotterdam&range=week')->assertOk()->assertSee('Port strike halts Rotterdam')->assertDontSee('Old story about Mars');
        $this->fakeWeb();
        $this->get('/news?q=mars&range=any')->assertOk()->assertSee('Old story about Mars');
        $this->fakeWeb();
        $from = now()->subDays(30)->toDateString();
        $to = now()->subDays(10)->toDateString();
        $this->get("/news?q=mars&from=$from&to=$to")->assertOk()->assertSee('Old story about Mars')->assertDontSee('Port strike halts');
    }

    public function test_every_category_and_region_page_loads(): void
    {
        $this->fakeWeb();
        $this->actingAs(User::factory()->customer()->create());
        foreach (array_keys(config('news.categories')) as $cat) {
            $this->get("/news?category=$cat")->assertOk();
            $this->get("/news?category=$cat&region=global")->assertOk();
        }
        $page = $this->get('/news');
        foreach (['Politik', 'Ekonomi', 'Dunia / Internasional', 'Teknologi', 'Olahraga', 'Cargo / Logistik'] as $label) {
            $page->assertSee($label, false);
        }
    }

    public function test_news_offline_shows_message_not_fake_articles(): void
    {
        \Illuminate\Support\Facades\Cache::flush();
        Http::fake(['*' => Http::response('down', 500)]);
        $this->actingAs(User::factory()->customer()->create());
        $this->get('/news')->assertOk()->assertSee('tidak bisa dijangkau')->assertDontSee('images/news/', false);
    }

    public function test_news_feed_parser_handles_bing_and_google_formats(): void
    {
        $svc = app(\App\Services\NewsFeedService::class);
        $bing = '<?xml version="1.0"?><rss version="2.0" xmlns:News="https://www.bing.com/news/search?q=x&amp;format=RSS"><channel><item><title>Rates up</title>'
            .'<link>http://www.bing.com/news/apiclick.aspx?ref=FexRss&amp;aid=&amp;url=https%3a%2f%2freal.example%2fstory&amp;c=1</link><description>d</description>'
            .'<pubDate>Mon, 30 Nov 2026 01:00:00 GMT</pubDate><News:Source>Reuters</News:Source><News:Image>https://img.example/i.jpg</News:Image></item></channel></rss>';
        $r = $svc->parse($bing, 'Bing News')[0];
        $this->assertSame('https://real.example/story', $r['url']);
        $this->assertSame('https://img.example/i.jpg', $r['image']);
        $this->assertSame('Reuters', $r['source']);
        $g = '<rss version="2.0"><channel><item><title>Ship stuck - Reuters</title><link>https://news.google.com/rss/articles/abc</link><source url="https://reuters.com">Reuters</source><pubDate>Mon, 30 Nov 2026 01:00:00 GMT</pubDate></item></channel></rss>';
        $this->assertSame('Ship stuck', $svc->parse($g, 'Google News')[0]['title']);
        $this->assertNull($svc->parse('not xml', 'x'));
    }

    public function test_og_image_and_google_id_decoding(): void
    {
        $svc = app(\App\Services\NewsFeedService::class);
        $this->assertSame('https://cdn.example/a.jpg', $svc->ogImage('<meta content="https://cdn.example/a.jpg" property="og:image">', 'https://x.test/p'));
        $this->assertSame('https://x.test/img/a.jpg', $svc->ogImage('<meta property="og:image" content="/img/a.jpg">', 'https://x.test/p'));
        $this->assertNull($svc->ogImage('<meta property="og:image" content="https://x.test/logo.png">', 'https://x.test/p'));
        $url = 'https://www.example.com/news/story-1';
        $id = rtrim(strtr(base64_encode("\x08\x13\x22".chr(strlen($url)).$url."\xd2\x01\x00"), '+/', '-_'), '=');
        $this->assertSame($url, $svc->decodeGoogleId($id));
        $this->assertSame('https://real.example/x', $svc->parseBatchUrl(")]}'\n\n".json_encode([['wrb.fr', 'Fbv4je', json_encode(['garturlres', 'https://real.example/x', 1])]])));
    }

    public function test_news_refresh_command_runs(): void
    {
        $this->fakeWeb();
        $this->artisan('news:refresh')->assertSuccessful();
    }

    public function test_map_search_returns_bounding_box_for_countries(): void
    {
        Http::fake(['nominatim.openstreetmap.org/*' => Http::response([['display_name' => 'Indonesia', 'lat' => '-2.4', 'lon' => '117.9', 'boundingbox' => ['-11.0', '6.0', '95.0', '141.0']]])]);
        $this->actingAsRole('operator');
        $this->getJson('/api/map/search?q=Indonesia')->assertOk()->assertJsonPath('data.places.0.boundingbox.0', -11);
    }
}
