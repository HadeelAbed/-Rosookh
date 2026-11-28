<?php

namespace Database\Factories;

use App\Models\MemorizationPlan;
use App\Models\Surah;
use Illuminate\Database\Eloquent\Factories\Factory;

class MemorizationPlanFactory extends Factory
{
    protected $model = MemorizationPlan::class;

    public function definition(): array
    {
        $surah = Surah::inRandomOrder()->first();

        return [
            'user_id' => null, // Set in tests
            'name' => 'خطة '.fake()->words(3, true),
            'description' => fake()->optional()->sentence(),
            'type' => fake()->randomElement(['surah', 'juz', 'page_range', 'custom']),
            'target_surah_id' => $surah?->id,
            'target_juz' => fake()->numberBetween(1, 30),
            'start_page' => fake()->numberBetween(1, 604),
            'end_page' => fake()->numberBetween(1, 604),
            'start_ayah_id' => null,
            'end_ayah_id' => null,
            'daily_target_ayahs' => fake()->numberBetween(1, 10),
            'weekly_target_sessions' => fake()->numberBetween(1, 7),
            'start_date' => now()->subDays(fake()->numberBetween(0, 30))->toDateString(),
            'target_end_date' => now()->addDays(fake()->numberBetween(30, 365))->toDateString(),
            'actual_end_date' => null,
            'status' => fake()->randomElement(['active', 'paused', 'completed', 'abandoned']),
            'settings' => [],
        ];
    }

    public function active(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'active',
        ]);
    }

    public function completed(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'completed',
            'actual_end_date' => now()->toDateString(),
        ]);
    }

    public function forSurah(Surah $surah): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => 'surah',
            'target_surah_id' => $surah->id,
        ]);
    }
}
