<?php

namespace Tests\Feature;

use App\Models\Carrier;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Models\TrackingEvent;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\BuildsShipments;
use Tests\TestCase;

class DashboardAndWebTest extends TestCase
{
    use BuildsShipments, RefreshDatabase;

    // ---------- Dashboard numbers come from the database ----------

    public function test_dashboard_api_reflects_database_content(): void
    {
        $carrier = Carrier::factory()->create(['name' => 'Alpha Line']);
        Shipment::factory()->inTransit()->count(2)->create(['carrier_id' => $carrier->id]);
        Shipment::factory()->inTransit()->create(['carrier_id' => $carrier->id, 'is_delayed' => true, 'delay_minutes' => 120]);
        Shipment::factory()->status(\App\Enums\ShipmentStatus::DELIVERED)->create(['carrier_id' => $carrier->id]);
        ShipmentException::factory()->create(); // OPEN
        $this->actingAsRole('admin');

        $this->getJson('/api/dashboard')->assertOk()
            ->assertJsonPath('data.totals.total', 5)           // 4 above + 1 created by the exception factory
            ->assertJsonPath('data.totals.in_transit', 3)
            ->assertJsonPath('data.totals.delivered', 1)
            ->assertJsonPath('data.totals.delayed', 1)
            ->assertJsonPath('data.totals.open_exceptions', 1)
            ->assertJsonPath('data.by_status.IN_TRANSIT', 3)
            ->assertJsonPath('data.rates.average_delay_minutes', 120);
    }

    public function test_dashboard_is_scoped_for_customers(): void
    {
        $me = User::factory()->customer()->create();
        Shipment::factory()->count(2)->create(['customer_id' => $me->id]);
        Shipment::factory()->count(3)->create();
        Sanctum::actingAs($me);

        $this->getJson('/api/dashboard')->assertOk()->assertJsonPath('data.totals.total', 2);
    }

    // ---------- Web: authentication & authorization ----------

    public function test_guests_are_redirected_to_login(): void
    {
        foreach (['/dashboard', '/shipments', '/exceptions', '/tracking', '/reports', '/users'] as $url) {
            $this->get($url)->assertRedirect('/login');
        }
    }

    public function test_web_login_and_logout(): void
    {
        $user = User::factory()->create(['email' => 'web@example.com']);

        $this->post('/login', ['email' => 'web@example.com', 'password' => 'wrong'])->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->post('/login', ['email' => 'web@example.com', 'password' => 'password'])->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($user);

        $this->post('/logout')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_web_register_creates_customer(): void
    {
        $this->post('/register', [
            'name' => 'Reg User', 'email' => 'reg@example.com', 'role' => 'admin',
            'password' => 'password123', 'password_confirmation' => 'password123',
        ])->assertRedirect('/dashboard');

        $this->assertDatabaseHas('users', ['email' => 'reg@example.com', 'role' => 'customer']);
    }

    public function test_customer_sees_only_own_shipments_in_web(): void
    {
        $me = User::factory()->customer()->create();
        $mine = Shipment::factory()->create(['customer_id' => $me->id, 'shipment_number' => 'CT-000111']);
        $other = Shipment::factory()->create(['shipment_number' => 'CT-000222']);

        $this->actingAs($me)->get('/shipments')->assertOk()->assertSee('CT-000111')->assertDontSee('CT-000222');
        $this->actingAs($me)->get("/shipments/{$mine->id}")->assertOk();
        $this->actingAs($me)->get("/shipments/{$other->id}")->assertForbidden();
        $this->actingAs($me)->get('/shipments/create')->assertForbidden();
        $this->actingAs($me)->get("/shipments/{$mine->id}/edit")->assertForbidden();
        $this->actingAs($me)->delete("/shipments/{$mine->id}")->assertForbidden();
    }

    public function test_admin_only_pages_are_forbidden_for_operators_and_customers(): void
    {
        foreach (['/users', '/audit-logs', '/carriers', '/locations'] as $url) {
            $this->actingAs(User::factory()->operator()->create())->get($url)->assertForbidden();
            $this->actingAs(User::factory()->customer()->create())->get($url)->assertForbidden();
            $this->actingAs(User::factory()->admin()->create())->get($url)->assertOk();
        }
        $this->actingAs(User::factory()->customer()->create())->get('/reports')->assertForbidden();
        $this->actingAs(User::factory()->operator()->create())->get('/reports')->assertOk();
    }

    public function test_customer_cannot_post_web_tracking_or_exception(): void
    {
        $me = User::factory()->customer()->create();
        $shipment = Shipment::factory()->create(['customer_id' => $me->id]);

        $this->actingAs($me)->post("/shipments/{$shipment->id}/tracking", ['status' => 'BOOKED'])->assertForbidden();
        $this->actingAs($me)->post("/shipments/{$shipment->id}/exceptions", ['type' => 'DAMAGED', 'severity' => 'LOW'])->assertForbidden();
    }

    public function test_admin_cannot_demote_self_and_role_change_works_for_others(): void
    {
        $admin = User::factory()->admin()->create();
        $other = User::factory()->customer()->create();

        $this->actingAs($admin)->patch("/users/{$admin->id}", ['role' => 'customer', 'is_active' => 1])->assertSessionHasErrors('user');
        $this->assertTrue($admin->fresh()->isAdmin());

        $this->actingAs($admin)->patch("/users/{$other->id}", ['role' => 'operator', 'is_active' => 1])->assertRedirect();
        $this->assertTrue($other->fresh()->isOperator());
    }

    // ---------- Web: end-to-end render of every page with realistic data ----------

    public function test_seeded_demo_data_renders_all_pages_for_each_role(): void
    {
        $this->seed(DemoSeeder::class);

        $this->assertGreaterThan(20, Shipment::count());
        $this->assertGreaterThan(0, TrackingEvent::count());

        $shipment = Shipment::where('current_status', 'IN_TRANSIT')->first();
        $pages = ['/dashboard', '/shipments', "/shipments/{$shipment->id}", "/shipments/{$shipment->id}/edit", '/shipments/create',
            '/tracking', '/exceptions', '/notifications', '/reports', '/carriers', '/locations', '/users', '/audit-logs',
            '/shipments?status=IN_TRANSIT&delayed=yes&sort=expected_arrival_at&dir=asc', '/reports?date_from=2020-01-01'];

        $admin = User::where('email', 'admin@cargotrace.test')->first();
        foreach ($pages as $page) {
            $this->actingAs($admin)->get($page)->assertOk();
        }

        $customer = User::where('email', 'customer@cargotrace.test')->first();
        foreach (['/dashboard', '/shipments', '/tracking', '/exceptions', '/notifications'] as $page) {
            $this->actingAs($customer)->get($page)->assertOk();
        }
        $own = Shipment::where('customer_id', $customer->id)->first();
        $this->actingAs($customer)->get("/shipments/{$own->id}")->assertOk()->assertSee($own->shipment_number);
    }

    public function test_csv_export_and_tracking_lookup(): void
    {
        $this->seed(DemoSeeder::class);
        $operator = User::where('email', 'operator@cargotrace.test')->first();
        $shipment = Shipment::first();

        $response = $this->actingAs($operator)->get('/reports/export')->assertOk();
        $this->assertStringContainsString('text/csv', $response->headers->get('Content-Type'));

        $this->actingAs($operator)->get('/tracking?number='.$shipment->shipment_number)->assertRedirect("/shipments/{$shipment->id}");
    }

    public function test_demo_data_is_consistent(): void
    {
        $this->seed(DemoSeeder::class);

        foreach (Shipment::with('trackingEvents')->get() as $s) {
            $events = $s->trackingEvents;
            $this->assertEquals($events->sortBy('occurred_at')->pluck('id')->all(), $events->pluck('id')->all());
            if ($s->current_status->value === 'DELIVERED') {
                $this->assertNotNull($s->actual_arrival_at, $s->shipment_number);
            }
        }
        $this->assertTrue(Shipment::where('is_delayed', true)->exists());
    }

    public function test_web_route_names_are_not_shadowed_by_api_routes(): void
    {
        $this->assertSame(url('/shipments/5'), route('shipments.show', 5));
        $this->assertSame(url('/shipments'), route('shipments.index'));
        $this->assertSame(url('/api/shipments/5'), route('api.shipments.show', 5));
    }
}
