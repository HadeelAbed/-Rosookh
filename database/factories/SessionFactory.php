<?php

namespace Database\Factories;

use App\Models\MemorizationPlan;
use App\Models\Session;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class SessionFactory extends Factory
{
    protected $model = Session::class;

    public function definition(): array
    {
        return [
            'user_id' => User::inRandomOrder()->first()?->id ?? User::factory()->create()->id,
            'plan_id' => MemorizationPlan::inRandomOrder()->first()?->id,
            'type' => fake()->randomElement(['memorize', 'recite', 'review', 'listen']),
            'status' => fake()->randomElement(['in_progress', 'completed', 'abandoned']),
            'started_at' => now()->subDays(fake()->numberBetween(0, 30)),
            'ended_at' => fake()->optional()->dateTimeBetween('-30 days', 'now'),
            'duration_seconds' => fake()->numberBetween(60, 3600),
            'ayahs_count' => fake()->numberBetween(1, 20),
            'perfect_count' => fake()->numberBetween(0, 20),
            'mistakes_count' => fake()->numberBetween(0, 5),
            'notes' => fake()->optional()->sentence(),
            'audio_path' => null,
            'metadata' => [],
        ];
    }

    public function completed(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'completed',
            'ended_at' => now(),
            'duration_seconds' => fake()->numberBetween(60, 3600),
        ]);
    }

    public function inProgress(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'in_progress',
            'ended_at' => null,
        ]);
    }

    public function memorize(): static
    {
        return $this->state(fn (array $attributes) => ['type' => 'memorize']);
    }

    public function recite(): static
    {
        return $this->state(fn (array $attributes) => ['type' => 'recite']);
    }

    public function review(): static
    {
        return $this->state(fn (array $attributes) => ['type' => 'review']);
    }
}
