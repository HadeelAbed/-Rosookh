<?php

namespace Database\Factories;

use App\Models\ChildProfile;
use Illuminate\Database\Eloquent\Factories\Factory;

class ChildProfileFactory extends Factory
{
    protected $model = ChildProfile::class;

    public function definition(): array
    {
        $avatars = ['avatar_1', 'avatar_2', 'avatar_3', 'avatar_4', 'avatar_5', 'avatar_6'];
        $companions = ['companion_1', 'companion_2', 'companion_3', 'companion_4'];
        $colors = ['#F97316', '#06B6D4', '#EC4899', '#22C55E', '#8B5CF6', '#F59E0B'];

        return [
            'user_id' => null, // Set in tests
            'nickname' => fake()->firstName(),
            'birth_year' => fake()->numberBetween(2010, 2018), // Ages 7-15
            'avatar_id' => fake()->randomElement($avatars),
            'theme_color' => fake()->randomElement($colors),
            'companion_id' => fake()->randomElement($companions),
            'current_level' => fake()->numberBetween(1, 10),
            'total_points' => fake()->numberBetween(0, 5000),
            'total_stars' => fake()->numberBetween(0, 200),
            'current_streak' => fake()->numberBetween(0, 30),
            'longest_streak' => fake()->numberBetween(0, 60),
            'last_activity_at' => now()->subDays(fake()->numberBetween(0, 7)),
            'parent_notes' => fake()->optional()->sentence(),
        ];
    }
}
