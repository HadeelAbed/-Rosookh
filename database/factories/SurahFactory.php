<?php

namespace Database\Factories;

use App\Models\Surah;
use Illuminate\Database\Eloquent\Factories\Factory;

class SurahFactory extends Factory
{
    protected $model = Surah::class;

    public function definition(): array
    {
        static $counter = 1;
        $number = $counter++;

        return [
            'number' => $number,
            'name_ar' => "سورة {$number}",
            'name_en' => "Surah {$number}",
            'name_transliteration' => "Surah {$number}",
            'revelation_type' => fake()->randomElement(['meccan', 'medinan']),
            'ayah_count' => fake()->numberBetween(3, 286),
            'page_start' => fake()->numberBetween(1, 604),
            'page_end' => fake()->numberBetween(1, 604),
            'juz_start' => fake()->numberBetween(1, 30),
            'juz_end' => fake()->numberBetween(1, 30),
            'hizb_start' => fake()->numberBetween(1, 60),
            'hizb_end' => fake()->numberBetween(1, 60),
            'rub_el_hizb_start' => fake()->numberBetween(1, 240),
            'rub_el_hizb_end' => fake()->numberBetween(1, 240),
            'bismillah_pre' => $number !== 1 && $number !== 9,
            'ruku_count' => fake()->numberBetween(1, 40),
        ];
    }
}
