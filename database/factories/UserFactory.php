<?php

namespace Database\Factories;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<User> */
class UserFactory extends Factory
{
    protected $model = User::class;

    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'password' => 'password', // hashed automatically by the model cast
            'role' => UserRole::CUSTOMER,
            'company' => fake()->company(),
            'is_active' => true,
            'email_verified_at' => now(),
        ];
    }

    public function admin(): static
    {
        return $this->state(['role' => UserRole::ADMIN, 'company' => null]);
    }

    public function operator(): static
    {
        return $this->state(['role' => UserRole::OPERATOR, 'company' => null]);
    }

    public function customer(): static
    {
        return $this->state(['role' => UserRole::CUSTOMER]);
    }
}
