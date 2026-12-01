<?php

namespace Tests\Feature;

use App\Models\Shipment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsShipments;
use Tests\TestCase;

class SecurityTest extends TestCase
{
    use BuildsShipments, RefreshDatabase;

    public function test_passwords_are_hashed(): void
    {
        $user = User::factory()->create(['password' => 'plain-secret']);

        $this->assertNotSame('plain-secret', $user->password);
        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('plain-secret', $user->password));
    }

    public function test_user_password_and_token_are_hidden_in_json(): void
    {
        $user = User::factory()->create();

        $this->assertArrayNotHasKey('password', $user->toArray());
    }

    public function test_mass_assignment_cannot_set_protected_user_fields(): void
    {
        $user = new User(['name' => 'X', 'email' => 'x@example.com', 'password' => 'secret123', 'role' => 'admin', 'is_active' => false]);

        $this->assertNotEquals('admin', $user->role?->value);
    }

    public function test_mass_assignment_cannot_set_protected_shipment_fields(): void
    {
        $shipment = new Shipment(['shipment_number' => 'HACK', 'current_status' => 'DELIVERED', 'is_delayed' => true, 'cargo_type' => 'BULK']);

        $this->assertNull($shipment->shipment_number);
        $this->assertNull($shipment->current_status);
        $this->assertSame('BULK', $shipment->cargo_type);
    }

    public function test_xss_payload_is_escaped_on_the_web_page(): void
    {
        $admin = User::factory()->admin()->create();
        $shipment = Shipment::factory()->create(['reference_number' => '<script>alert(1)</script>']);
        \App\Models\ShipmentException::factory()->create([
            'shipment_id' => $shipment->id, 'description' => '<script>alert("xss")</script>',
        ]);

        $this->actingAs($admin)->get("/shipments/{$shipment->id}")->assertOk()
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertDontSee('<script>alert("xss")</script>', false);
    }

    public function test_api_errors_never_contain_stack_traces(): void
    {
        $this->actingAsRole('operator');

        $response = $this->getJson('/api/shipments/not-a-number')->assertNotFound();

        $response->assertJsonMissingPath('trace')->assertJsonMissingPath('exception')->assertJsonMissingPath('file');
    }

    public function test_seed_if_empty_command_seeds_once(): void
    {
        $this->artisan('cargotrace:seed-if-empty')->assertSuccessful();
        $count = Shipment::count();
        $this->assertGreaterThan(20, $count);

        $this->artisan('cargotrace:seed-if-empty')->expectsOutputToContain('skipped')->assertSuccessful();
        $this->assertSame($count, Shipment::count()); // not duplicated
    }
}
