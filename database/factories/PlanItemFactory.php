<?php

namespace Database\Factories;

use App\Models\MemorizationPlan;
use App\Models\PlanItem;
use App\Models\Surah;
use Illuminate\Database\Eloquent\Factories\Factory;

class PlanItemFactory extends Factory
{
    protected $model = PlanItem::class;

    public function definition(): array
    {
        $plan = MemorizationPlan::inRandomOrder()->first() ?? MemorizationPlan::factory()->create();
        $surah = Surah::inRandomOrder()->first() ?? Surah::factory()->create();
        $start = fake()->numberBetween(1, max(1, $surah->ayah_count - 5));
        $end = min($start + fake()->numberBetween(1, 5), $surah->ayah_count);

        return [
            'plan_id' => $plan->id,
            'surah_id' => $surah->id,
            'ayah_start' => $start,
            'ayah_end' => $end,
            'ayahs_count' => $end - $start + 1,
            'target_date' => now()->addDays(fake()->numberBetween(0, 30))->toDateString(),
            // فريد داخل الخطة (قيد unique على plan_id + order_index)
            'order_index' => fake()->unique()->numberBetween(1, 999999),
            // افتراضي حتمي: بند لم يبدأ بعد (استخدم pending()/done() للحالات الأخرى)
            'status' => 'pending',
            'completed_at' => fake()->optional()->dateTimeBetween('-30 days', 'now'),
            'session_id' => null,
        ];
    }

    public function forPlan(MemorizationPlan $plan, int $order): static
    {
        $surah = $plan->targetSurah ?? Surah::inRandomOrder()->first();
        $start = fake()->numberBetween(1, max(1, $surah->ayah_count - 5));
        $end = min($start + fake()->numberBetween(1, 5), $surah->ayah_count);

        return $this->state(fn (array $attributes) => [
            'plan_id' => $plan->id,
            'surah_id' => $surah->id,
            'ayah_start' => $start,
            'ayah_end' => $end,
            'ayahs_count' => $end - $start + 1,
            'order_index' => $order,
        ]);
    }

    public function pending(): static
    {
        return $this->state(fn (array $attributes) => ['status' => 'pending']);
    }

    public function done(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'done',
            'completed_at' => now(),
        ]);
    }
}
