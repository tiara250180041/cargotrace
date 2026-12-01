<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_register_creates_a_customer_and_returns_a_token(): void
    {
        $response = $this->postJson('/api/register', [
            'name' => 'New Customer', 'email' => 'new@example.com',
            'password' => 'secret-pass', 'password_confirmation' => 'secret-pass',
        ]);

        $response->assertCreated()->assertJsonPath('data.role', 'customer')->assertJsonStructure(['token']);
        $this->assertDatabaseHas('users', ['email' => 'new@example.com', 'role' => 'customer']);
        $this->assertNotSame('secret-pass', User::first()->password); // hashed
    }

    public function test_register_cannot_choose_the_admin_role(): void
    {
        $this->postJson('/api/register', [
            'name' => 'Sneaky', 'email' => 'sneaky@example.com', 'role' => 'admin', 'is_active' => true,
            'password' => 'secret-pass', 'password_confirmation' => 'secret-pass',
        ])->assertCreated();

        $this->assertDatabaseHas('users', ['email' => 'sneaky@example.com', 'role' => 'customer']);
    }

    public function test_register_validation_errors_return_422(): void
    {
        $this->postJson('/api/register', ['email' => 'not-an-email'])
            ->assertStatus(422)->assertJsonValidationErrors(['name', 'email', 'password']);
    }

    public function test_login_with_valid_credentials_returns_a_token(): void
    {
        $user = User::factory()->create(['email' => 'valid@example.com']);

        $this->postJson('/api/login', ['email' => 'valid@example.com', 'password' => 'password'])
            ->assertOk()->assertJsonPath('data.id', $user->id)->assertJsonStructure(['token']);
    }

    public function test_login_with_invalid_credentials_returns_401(): void
    {
        User::factory()->create(['email' => 'valid@example.com']);

        $this->postJson('/api/login', ['email' => 'valid@example.com', 'password' => 'wrong'])
            ->assertStatus(401)->assertJson(['message' => 'Email atau kata sandi salah.']);
    }

    public function test_disabled_user_cannot_login(): void
    {
        User::factory()->create(['email' => 'off@example.com', 'is_active' => false]);

        $this->postJson('/api/login', ['email' => 'off@example.com', 'password' => 'password'])->assertStatus(401);
    }

    public function test_protected_endpoints_require_authentication(): void
    {
        foreach (['/api/user', '/api/shipments', '/api/dashboard', '/api/carriers'] as $url) {
            $this->getJson($url)->assertStatus(401)->assertJson(['message' => 'Belum login.']);
        }
        $this->postJson('/api/shipments', [])->assertStatus(401);
    }

    public function test_token_grants_access_and_logout_revokes_it(): void
    {
        User::factory()->create(['email' => 'tok@example.com']);
        $token = $this->postJson('/api/login', ['email' => 'tok@example.com', 'password' => 'password'])->json('token');

        $this->withToken($token)->getJson('/api/user')->assertOk()->assertJsonPath('data.email', 'tok@example.com');

        $this->withToken($token)->postJson('/api/logout')->assertOk();
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }
}
