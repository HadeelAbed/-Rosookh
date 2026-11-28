<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class UserFactory extends Factory
{
    protected $model = User::class;

    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => Hash::make('password123'),
            'type' => 'adult',
            'avatar' => null,
            'preferences' => [],
            'last_login_at' => now(),
            'is_active' => true,
            'remember_token' => Str::random(10),
        ];
    }

    public function adult(): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => 'adult',
        ]);
    }

    public function child(): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => 'child',
            'email' => 'child_'.fake()->unique()->lexify('??????').'@rosookh.local',
        ]);
    }

    public function parent(): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => 'parent',
        ]);
    }

    public function admin(): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => 'admin',
        ]);
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_active' => false,
        ]);
    }

    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }
}
