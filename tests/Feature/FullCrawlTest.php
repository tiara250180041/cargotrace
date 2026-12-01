<?php

namespace Tests\Feature;

use App\Models\{Carrier, Location, Shipment, User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** Membuka semua halaman & menekan semua aksi untuk tiap peran: tidak boleh ada 500. */
class FullCrawlTest extends TestCase
{
    use RefreshDatabase;

    private const PAGES = [
        '/dashboard', '/shipments', '/shipments/create', '/tracking', '/exceptions', '/news', '/tools',
        '/notifications', '/reports', '/carriers', '/locations', '/users', '/audit-logs',
        '/shipments?q=zzz', '/shipments?status=IN_TRANSIT', '/shipments?delayed=1', '/shipments?transport_mode=SEA', '/shipments?q=CT-0&status=CREATED&delayed=0',
        '/tracking?number=CT-000001', '/tracking?number=TIDAKADA', '/exceptions?status=OPEN', '/exceptions?severity=HIGH', '/exceptions?type=DAMAGED',
        '/reports?date_from=2026-01-01&date_to=2026-12-31', '/reports/export', '/reports/export?date_from=2026-01-01',
        '/news?category=ekonomi', '/news?q=cargo', '/news?category=zzz', '/map/data', '/map/search?q=jakarta',
        '/notifications?page=2', '/audit-logs?page=2', '/users?q=a', '/carriers?q=x', '/locations?q=x', '/shipments?page=99',
    ];

    private function crawl(User $u, string $label): void
    {
        $this->actingAs($u);
        foreach (self::PAGES as $p) {
            $s = $this->get($p)->getStatusCode();
            // 403 hanya wajar untuk peran yang memang tidak berhak; 500/404 tidak boleh.
            $this->assertNotContains($s, [500, 404, 419], "$label GET $p => $s");
        }
    }

    private function seedAll(): void
    {
        $this->seed(\Database\Seeders\DatabaseSeeder::class);
    }

    public function test_empty_database_no_500_for_every_role(): void
    {
        Http::fake(fn () => Http::response('', 500));
        foreach (['admin' => User::factory()->admin(), 'operator' => User::factory()->operator(), 'customer' => User::factory()->customer()] as $label => $f) {
            $this->crawl($f->create(), "kosong/$label");
        }
    }

    public function test_seeded_database_no_500_for_every_role_even_when_internet_down(): void
    {
        $this->seedAll();
        Http::fake(fn () => Http::response('', 500));
        foreach (['admin', 'operator', 'customer'] as $role) {
            $this->crawl(User::where('role', $role)->first(), "penuh/$role");
        }
        // semua halaman detail & edit
        $this->actingAs(User::where('role', 'admin')->first());
        foreach (Shipment::all() as $sh) {
            foreach (["/shipments/{$sh->id}", "/shipments/{$sh->id}/edit", "/shipments/{$sh->id}/position", "/shipments/{$sh->id}/weather"] as $p) {
                $this->assertNotContains($this->get($p)->getStatusCode(), [404, 419, 500], $p);
            }
        }
        foreach (Location::all() as $l) {
            $this->assertNotContains($this->get("/locations/{$l->id}/weather")->getStatusCode(), [404, 419, 500]);
        }
        foreach (['/weather/countries', '/weather/forecast?lat=1&lon=1', '/weather/forecast', '/weather/places?q=jakarta', '/weather/places', '/geocode?q=jakarta', '/currency?from=IDR&to=USD&amount=1', '/currency?from=XXX&to=USD&amount=1', '/currency/rates?base=IDR'] as $p) {
            $this->assertNotContains($this->get($p)->getStatusCode(), [404, 419, 500], $p);
        }
    }

    public function test_null_and_missing_data_do_not_break_pages(): void
    {
        $this->seedAll();
        $admin = User::where('role', 'admin')->first();
        $this->actingAs($admin);
        $sh = Shipment::first();
        $sh->update(['reference_number' => null, 'volume_cbm' => null, 'estimated_arrival_at' => null, 'actual_arrival_at' => null, 'actual_departure_at' => null, 'delay_severity' => null, 'is_delayed' => false, 'delay_minutes' => null]);
        \DB::table('tracking_events')->where('shipment_id', $sh->id)->update(['location_id' => null, 'description' => null, 'latitude' => null, 'longitude' => null]);
        
        Http::fake(fn () => Http::response('', 500));
        foreach (["/shipments/{$sh->id}", "/shipments/{$sh->id}/edit", '/shipments', '/dashboard', '/tracking?number='.$sh->shipment_number, '/map/data', "/shipments/{$sh->id}/position", '/reports', '/exceptions', '/locations'] as $p) {
            $this->assertNotContains($this->get($p)->getStatusCode(), [404, 419, 500], $p);
        }
    }

    public function test_every_write_action_works(): void
    {
        $this->seedAll();
        $admin = User::where('role', 'admin')->first();
        $customer = User::where('role', 'customer')->first();
        $carrier = Carrier::where('is_active', true)->first();
        [$a, $b] = Location::take(2)->get();
        $this->actingAs($admin);

        // Tambah pengiriman (kasus error utama): nomor pendek <= 15 karakter
        $res = $this->post('/shipments', [
            'customer_id' => $customer->id, 'carrier_id' => $carrier->id, 'transport_mode' => 'SEA', 'origin_id' => $a->id, 'destination_id' => $b->id,
            'cargo_type' => 'GENERAL', 'weight_kg' => 500, 'volume_cbm' => 50,
            'expected_departure_at' => now()->addDay()->format('Y-m-d\TH:i'), 'expected_arrival_at' => now()->addDays(10)->format('Y-m-d\TH:i'),
            'items' => [['description' => 'Barang', 'quantity' => 2, 'weight_kg' => 10]],
        ]);
        $res->assertSessionHasNoErrors()->assertRedirect();
        $sh = Shipment::latest('id')->first();
        $this->assertMatchesRegularExpression('/^CT-\d{6}$/', $sh->shipment_number);
        $this->assertLessThanOrEqual(15, strlen($sh->shipment_number));

        $this->get("/shipments/{$sh->id}")->assertOk();
        $this->get("/shipments/{$sh->id}/edit")->assertOk();
        $this->put("/shipments/{$sh->id}", [
            'customer_id' => $customer->id, 'carrier_id' => $carrier->id, 'transport_mode' => 'AIR', 'origin_id' => $a->id, 'destination_id' => $b->id,
            'cargo_type' => 'GENERAL', 'weight_kg' => 600, 'expected_departure_at' => now()->addDay()->format('Y-m-d\TH:i'), 'expected_arrival_at' => now()->addDays(9)->format('Y-m-d\TH:i'),
        ])->assertSessionHasNoErrors();

        // Pelacakan
        foreach (['BOOKED', 'PICKED_UP', 'IN_TRANSIT'] as $st) {
            $this->post("/shipments/{$sh->id}/tracking", ['status' => $st, 'location_id' => $a->id, 'description' => 'Uji', 'occurred_at' => now()->format('Y-m-d\TH:i')])->assertSessionHasNoErrors();
        }
        // Kendala
        $this->post("/shipments/{$sh->id}/exceptions", ['type' => 'DAMAGED', 'severity' => 'HIGH', 'description' => 'Rusak'])->assertSessionHasNoErrors();
        $ex = \App\Models\ShipmentException::latest('id')->first();
        $this->patch("/exceptions/{$ex->id}", ['status' => 'INVESTIGATING'])->assertSessionHasNoErrors();
        $this->patch("/exceptions/{$ex->id}", ['status' => 'RESOLVED', 'resolution_note' => 'Selesai'])->assertSessionHasNoErrors();

        // Ekspedisi & Lokasi
        $this->post('/carriers', ['name' => 'Uji Ekspedisi', 'code' => 'UJI', 'contact_email' => 'uji@example.com'])->assertSessionHasNoErrors();
        $c = Carrier::where('code', 'UJI')->first();
        $this->delete("/carriers/{$c->id}")->assertSessionHasNoErrors();
        $this->post('/locations', ['name' => 'Gudang Uji', 'city' => 'Bekasi', 'country' => 'Indonesia', 'latitude' => -6.2, 'longitude' => 106.9, 'type' => 'WAREHOUSE'])->assertSessionHasNoErrors();
        $l = Location::where('name', 'Gudang Uji')->first();
        $this->delete("/locations/{$l->id}")->assertSessionHasNoErrors();
        // hapus lokasi yang dipakai: pesan error, bukan 500
        $this->assertNotSame(500, $this->delete("/locations/{$a->id}")->getStatusCode());
        $this->assertNotSame(500, $this->delete("/carriers/{$carrier->id}")->getStatusCode());

        // Pengguna, notifikasi
        $this->patch("/users/{$customer->id}", ['role' => 'customer', 'is_active' => 1])->assertSessionHasNoErrors();
        $this->post('/notifications/read-all')->assertSessionHasNoErrors();
        $n = \App\Models\UserNotification::first();
        if ($n) { $this->post("/notifications/{$n->id}/read")->assertSessionHasNoErrors(); }

        // Hapus pengiriman
        $this->delete("/shipments/{$sh->id}")->assertSessionHasNoErrors();
        $this->get('/shipments')->assertOk();
    }
}
