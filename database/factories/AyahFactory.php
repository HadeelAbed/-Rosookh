<?php

namespace Database\Factories;

use App\Models\Ayah;
use App\Models\Surah;
use Illuminate\Database\Eloquent\Factories\Factory;

class AyahFactory extends Factory
{
    protected $model = Ayah::class;

    public function definition(): array
    {
        $surah = Surah::inRandomOrder()->first() ?? Surah::factory()->create();

        return [
            'surah_id' => $surah->id,
            'number_in_surah' => fake()->numberBetween(1, $surah->ayah_count),
            'number_in_quran' => fake()->unique()->numberBetween(1, 6236),
            'text_uthmani' => 'نص الآية القرآنية بالرسم العثماني',
            'text_simple' => 'نص الآية المبسط',
            'text_imlaei' => 'نص الآية الإملائي',
            'page_number' => fake()->numberBetween(1, 604),
            'juz_number' => fake()->numberBetween(1, 30),
            'hizb_number' => fake()->numberBetween(1, 60),
            'rub_el_hizb' => fake()->numberBetween(1, 240),
            'sajdah' => false,
            'sajdah_type' => null,
            'ruku_number' => fake()->numberBetween(1, 40),
            'manzil_number' => fake()->numberBetween(1, 7),
            'juz_start_ayah' => false,
            'hizb_start_ayah' => false,
            'page_start_ayah' => false,
        ];
    }

    public function forSurah(Surah $surah): static
    {
        return $this->state(fn (array $attributes) => [
            'surah_id' => $surah->id,
            'page_number' => $surah->page_start,
            'juz_number' => $surah->juz_start,
            'hizb_number' => $surah->hizb_start,
        ]);
    }
}
