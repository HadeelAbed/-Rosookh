<?php

namespace Tests\Feature\Child;

use App\Models\Ayah;
use App\Models\ChildProfile;
use App\Models\MemorizationPlan;
use App\Models\PlanItem;
use App\Models\ReviewQueue;
use App\Models\Surah;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\SurahSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ChildJourneyTest extends TestCase
{
    use RefreshDatabase;

    /** @test */
    public function the_child_journey_connects_task_recite_review_and_next_task(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $this->seed(SurahSeeder::class);

        $child = User::factory()->create(['type' => 'child']);
        $child->assignRole('child');
        ChildProfile::factory()->create([
            'user_id' => $child->id,
            'current_level' => 1,
            'total_stars' => 0,
            'total_points' => 0,
        ]);

        $surah = Surah::first();

        $ayahs = collect(range(1, 5))->map(fn ($number) => Ayah::factory()->create([
            'surah_id' => $surah->id,
            'number_in_surah' => $number,
            'text_uthmani' => "نص الآية $number",
        ]));

        $plan = MemorizationPlan::factory()->create([
            'user_id' => $child->id,
            'status' => 'active',
            'type' => 'surah',
            'target_surah_id' => $surah->id,
            'daily_target_ayahs' => 3,
        ]);

        $firstItem = PlanItem::factory()->create([
            'plan_id' => $plan->id,
            'surah_id' => $surah->id,
            'ayah_start' => 1,
            'ayah_end' => 3,
            'ayahs_count' => 3,
            'target_date' => today()->toDateString(),
            'order_index' => 1,
            'status' => 'pending',
        ]);

        PlanItem::factory()->create([
            'plan_id' => $plan->id,
            'surah_id' => $surah->id,
            'ayah_start' => 4,
            'ayah_end' => 5,
            'ayahs_count' => 2,
            'target_date' => today()->addDay()->toDateString(),
            'order_index' => 2,
            'status' => 'pending',
        ]);

        // 1) لوحة الطفل تعرض مهمة اليوم وتربطها بصفحة المهمة
        $this->actingAs($child)->get(route('child.dashboard'))
            ->assertOk()
            ->assertSee('هيا نبدأ')
            ->assertSee(route('child.task.show', $firstItem), false);

        // 2) صفحة المهمة بخطواتها الثلاث
        $this->actingAs($child)->get(route('child.task.show', $firstItem))
            ->assertOk()
            ->assertSee('استمع')
            ->assertSee('اقرأ')
            ->assertSee('سمّع');

        // 3) الاستماع والقراءة يُسجّلان في الجلسات
        $this->actingAs($child)->postJson(route('child.task.activity', $firstItem), [
            'type' => 'listen',
            'duration_seconds' => 60,
        ])->assertOk();

        $this->actingAs($child)->postJson(route('child.task.activity', $firstItem), [
            'type' => 'read',
            'duration_seconds' => 45,
        ])->assertOk();

        // 4) إنهاء التسميع: نجاح، جيد، ثم متعثرة
        $this->actingAs($child)->postJson(route('child.task.complete', $firstItem), [
            'ratings' => [
                $ayahs[0]->id => 'perfect',
                $ayahs[1]->id => 'good',
                $ayahs[2]->id => 'needs_work',
            ],
            'duration_seconds' => 180,
        ])
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('summary.perfect', 1)
            ->assertJsonPath('summary.good', 1)
            ->assertJsonPath('summary.needs_work', 1)
            ->assertJsonPath('stars', 3)
            ->assertJsonPath('next.surah', $surah->name_ar);

        $this->assertSame('done', $firstItem->fresh()->status);

        // 5) كل آية دخلت دورة المراجعة بفاصلها الصحيح
        $this->assertSame(3, ReviewQueue::where('user_id', $child->id)->count());

        $this->assertDatabaseHas('review_queue', [
            'user_id' => $child->id,
            'ayah_id' => $ayahs[0]->id,
            'interval_days' => 3,
        ]);
        $this->assertSame(
            now()->addDays(3)->toDateString(),
            ReviewQueue::where('user_id', $child->id)->where('ayah_id', $ayahs[0]->id)->first()->due_date->toDateString()
        );
        $this->assertDatabaseHas('review_queue', [
            'user_id' => $child->id,
            'ayah_id' => $ayahs[1]->id,
            'interval_days' => 1,
        ]);
        $this->assertSame(
            now()->addDay()->toDateString(),
            ReviewQueue::where('user_id', $child->id)->where('ayah_id', $ayahs[1]->id)->first()->due_date->toDateString()
        );
        $this->assertDatabaseHas('review_queue', [
            'user_id' => $child->id,
            'ayah_id' => $ayahs[2]->id,
            'interval_days' => 1,
        ]);
        $this->assertSame(
            now()->toDateString(),
            ReviewQueue::where('user_id', $child->id)->where('ayah_id', $ayahs[2]->id)->first()->due_date->toDateString()
        );

        // 6) الطفل يشوف الآية المستحقة اليوم في صفحة المراجعة ويراجعها
        $this->actingAs($child)->get(route('child.review.index'))
            ->assertOk()
            ->assertSee('راجع آياتك')
            ->assertSee('نص الآية 3');

        $review = ReviewQueue::where('user_id', $child->id)->where('ayah_id', $ayahs[2]->id)->firstOrFail();

        $this->actingAs($child)->postJson(route('api.review.complete'), [
            'review_id' => $review->id,
            'rating' => 4,
        ])->assertOk()->assertJsonPath('interval_days', 3);

        // 7) بعد التقييم ما بقيت مراجعات مستحقة اليوم
        $this->assertSame(0, ReviewQueue::where('user_id', $child->id)->due()->count());

        $this->actingAs($child)->get(route('child.review.index'))
            ->assertOk()
            ->assertSee('ما عندك مراجعات اليوم')
            ->assertDontSee('نص الآية 3');

        $this->actingAs($child)->get(route('child.progress.index'))
            ->assertOk()
            ->assertDontSee('آية تحتاج مراجعة');

        // 8) الأرقام والرحلة مستمرة: النجوم والنقاط والمهمة التالية
        $profile = $child->childProfile->fresh();
        $this->assertSame(3, (int) $profile->total_stars);
        // 12 نقطة للمهمة + 8 نقاط للمراجعة
        $this->assertSame(20, (int) $profile->total_points);

        $this->actingAs($child)->get(route('child.dashboard'))
            ->assertOk()
            ->assertSee('الآيات 4–5');

        $this->actingAs($child)->get(route('child.tree.index'))->assertOk();
    }
}
