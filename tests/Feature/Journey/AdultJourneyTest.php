<?php

namespace Tests\Feature\Journey;

use App\Models\Ayah;
use App\Models\MemorizationPlan;
use App\Models\PlanItem;
use App\Models\ReviewQueue;
use App\Models\SavedAyah;
use App\Models\Session;
use App\Models\Surah;
use App\Models\User;
use Database\Seeders\RecitationSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\SurahSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * رحلة الكبار كاملة: تسجيل ← خطة ← حفظ ← تسميع ← مراجعة ← مكتبة ← تقدّم.
 */
class AdultJourneyTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected Surah $surah;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
        $this->seed(SurahSeeder::class);
        $this->seed(RecitationSeeder::class);

        $this->surah = Surah::where('number', 1)->firstOrFail();
    }

    /** @test */
    public function the_adult_journey_runs_from_registration_to_progress(): void
    {
        // 1) تسجيل حساب كبير جديد
        $this->post('/register', [
            'name' => 'هديل',
            'email' => 'journey@rosookh.test',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'type' => 'adult',
            'terms' => '1',
        ])->assertRedirect(route('adult.dashboard'));

        $this->user = User::firstWhere('email', 'journey@rosookh.test');
        $this->assertSame('adult', $this->user->type);
        $this->user->markEmailAsVerified();

        // 2) آيات الفاتحة (٧ آيات) كما في المصحف
        foreach (range(1, 7) as $number) {
            Ayah::factory()->create([
                'surah_id' => $this->surah->id,
                'number_in_surah' => $number,
                'text_uthmani' => 'نص الآية '.$number,
            ]);
        }

        // 3) لوحة التحكم تفتح وفيها دعوة لإنشاء خطة
        $this->actingAs($this->user->fresh())->get(route('adult.dashboard'))->assertOk();

        // 4) إنشاء خطة على سورة كاملة بـ٣ آيات يومياً
        $this->actingAs($this->user->fresh())->post(route('adult.plan.store'), [
            'name' => 'خطة الفاتحة',
            'target_type' => 'surah',
            'target_surah_id' => $this->surah->id,
            'daily_target_ayahs' => 3,
            'start_date' => today()->toDateString(),
        ])->assertRedirect();

        $plan = MemorizationPlan::where('user_id', $this->user->id)->firstOrFail();

        $this->assertSame('active', $plan->status);
        $this->assertSame(3, $plan->items()->count());

        $items = $plan->items()->orderBy('order_index')->get();

        $this->assertSame([1, 4, 7], $items->pluck('ayah_start')->all());
        $this->assertSame([3, 6, 7], $items->pluck('ayah_end')->all());
        $this->assertSame([3, 3, 1], $items->pluck('ayahs_count')->all());
        $this->assertSame(today()->toDateString(), $items[0]->target_date->toDateString());

        // 5) صفحة الخطة تعرض المهام
        $this->actingAs($this->user->fresh())->get(route('adult.plan.show', $plan))
            ->assertOk()
            ->assertSee('خطة الفاتحة');

        // 6) الخطة الأخرى لا تُفتح لمستخدم آخر
        $stranger = User::factory()->create(['type' => 'adult']);
        $stranger->assignRole('adult');
        $this->actingAs($stranger)->get(route('adult.plan.show', $plan))->assertForbidden();

        // 7) الحفظ: الصفحة ← بدء جلسة ← وسم آية ← إكمال
        $firstItem = $items[0];

        $this->actingAs($this->user->fresh())
            ->get(route('adult.memorize.show', $firstItem))
            ->assertOk()
            ->assertSee('نص الآية 1');

        $sessionId = $this->actingAs($this->user->fresh())
            ->postJson(route('api.memorize.start'), ['plan_item_id' => $firstItem->id])
            ->assertOk()
            ->json('session.id');

        $firstAyah = Ayah::where('surah_id', $this->surah->id)->where('number_in_surah', 1)->firstOrFail();

        // المهمة تُنجز فقط بعد تسجيل كل آيات نطاقها متقنة
        $itemAyahs = Ayah::where('surah_id', $firstItem->surah_id)
            ->whereBetween('number_in_surah', [$firstItem->ayah_start, $firstItem->ayah_end])
            ->orderBy('number_in_surah')
            ->get();

        foreach ($itemAyahs as $itemAyah) {
            $this->actingAs($this->user->fresh())
                ->postJson(route('api.memorize.ayah-status'), [
                    'session_id' => $sessionId,
                    'ayah_id' => $itemAyah->id,
                    'status' => 'memorized',
                    'is_perfect' => true,
                ])->assertOk();
        }

        $completed = $this->actingAs($this->user->fresh())
            ->postJson(route('api.memorize.complete'), [
                'session_id' => $sessionId,
            ])->assertOk()
            ->json();

        $this->assertSame($itemAyahs->count(), $completed['ayahs_count']);
        $this->assertSame($itemAyahs->count(), $completed['perfect_count']);
        $this->assertSame(0, $completed['mistakes_count']);
        $this->assertSame('done', $firstItem->fresh()->status);
        $this->assertSame(1, Session::where('user_id', $this->user->id)->completed()->count());

        $this->assertDatabaseHas('review_queue', [
            'user_id' => $this->user->id,
            'ayah_id' => $firstAyah->id,
        ]);

        $this->assertSame(1, (int) $this->user->adultProfile()->first()->current_streak);

        // 8) التسميع من صفحة التسميع: الجلسة تُفتح وتُحفظ تقييماتها
        $this->actingAs($this->user->fresh())
            ->get(route('adult.recite.show', ['session' => 's1', 'plan_item' => $firstItem->id]))
            ->assertOk()
            ->assertSee('نص الآية 1');

        $reciteSessionId = $this->actingAs($this->user->fresh())
            ->postJson(route('api.recite.start'), [
                'surah_id' => $this->surah->id,
                'ayah_start' => 1,
                'ayah_end' => 3,
            ])
            ->assertOk()
            ->json('session.id');

        $ratedAyahs = Ayah::where('surah_id', $this->surah->id)
            ->whereBetween('number_in_surah', [1, 3])
            ->orderBy('number_in_surah')
            ->get();

        $this->actingAs($this->user->fresh())
            ->postJson(route('api.recite.complete'), [
                'session_id' => $reciteSessionId,
                'ratings' => [
                    ['ayah_id' => $ratedAyahs[0]->id, 'rating' => 'perfect'],
                    ['ayah_id' => $ratedAyahs[1]->id, 'rating' => 'good'],
                    ['ayah_id' => $ratedAyahs[2]->id, 'rating' => 'needs_work'],
                ],
            ])->assertOk();

        $this->assertSame(2, Session::where('user_id', $this->user->id)->completed()->count());

        // إعادة إرسال نفس الجلسة (ضغطة مزدوجة أو إعادة تحميل) ما تحتسب جلسة ثانية
        $this->actingAs($this->user->fresh())
            ->postJson(route('api.recite.complete'), [
                'session_id' => $reciteSessionId,
                'ratings' => [
                    ['ayah_id' => $ratedAyahs[0]->id, 'rating' => 'perfect'],
                    ['ayah_id' => $ratedAyahs[1]->id, 'rating' => 'good'],
                    ['ayah_id' => $ratedAyahs[2]->id, 'rating' => 'needs_work'],
                ],
            ])->assertOk();

        $this->assertSame(2, Session::where('user_id', $this->user->id)->completed()->count());

        // المتقنة تخرج من «مستحقة اليوم»، والمتعثرة تصير مستحقة اليوم
        $this->assertGreaterThan(
            today()->toDateString(),
            ReviewQueue::where('user_id', $this->user->id)->where('ayah_id', $ratedAyahs[0]->id)->first()->due_date->toDateString()
        );
        $this->assertSame(
            today()->toDateString(),
            ReviewQueue::where('user_id', $this->user->id)->where('ayah_id', $ratedAyahs[2]->id)->first()->due_date->toDateString()
        );

        // 9) صفحة المراجعة تعرض الآية المستحقة
        $this->actingAs($this->user->fresh())->get(route('adult.review.index'))
            ->assertOk()
            ->assertSee('قيّم مراجعتك');

        $dueTexts = $this->actingAs($this->user->fresh())
            ->getJson(route('api.review.due'))
            ->assertOk()
            ->json();

        $this->assertContains('نص الآية 3', collect($dueTexts)->pluck('ayah.text_uthmani')->all());
        $this->assertNotContains('نص الآية 1', collect($dueTexts)->pluck('ayah.text_uthmani')->all());

        $due = ReviewQueue::where('user_id', $this->user->id)
            ->where('ayah_id', $ratedAyahs[2]->id)
            ->firstOrFail();

        $this->actingAs($this->user->fresh())
            ->postJson(route('api.review.complete'), ['review_id' => $due->id, 'rating' => 4])
            ->assertOk()
            ->assertJsonPath('interval_days', 3);

        $this->assertSame(
            today()->addDays(3)->toDateString(),
            $due->fresh()->due_date->toDateString()
        );

        // 10) بعد التقييم ما بقيت مراجعة مستحقة اليوم
        $this->assertSame(0, ReviewQueue::where('user_id', $this->user->id)->due()->count());

        $this->actingAs($this->user->fresh())->get(route('adult.review.index'))->assertOk();

        // 11) المكتبة: حفظ آية ثم إزالتها
        $this->actingAs($this->user->fresh())
            ->postJson(route('adult.library.saved.toggle'), ['ayah_id' => $firstAyah->id])
            ->assertOk()
            ->assertJsonPath('saved', true);

        $this->assertSame(1, SavedAyah::where('user_id', $this->user->id)->count());

        $this->actingAs($this->user->fresh())->get(route('adult.library.saved'))
            ->assertOk()
            ->assertSee('نص الآية 1');

        $this->actingAs($this->user->fresh())
            ->postJson(route('adult.library.saved.toggle'), ['ayah_id' => $firstAyah->id])
            ->assertOk()
            ->assertJsonPath('saved', false);

        $this->assertSame(0, SavedAyah::where('user_id', $this->user->id)->count());

        // 12) التقدّم يجمع الأرقام من الجلسات والمهام
        $this->actingAs($this->user->fresh())->get(route('adult.progress.index'))
            ->assertOk()
            ->assertSee($this->surah->name_ar);

        $profile = $this->user->adultProfile()->first();
        $this->assertSame(2, (int) $profile->total_sessions);
        $this->assertGreaterThanOrEqual(6, (int) $profile->total_ayahs_memorized);

        // 13) المكتبة: صفحة السورة تفتح
        $this->actingAs($this->user->fresh())
            ->get(route('adult.library.surah', $this->surah->number))
            ->assertOk()
            ->assertSee($this->surah->name_ar);
    }

    /** @test */
    public function the_recite_page_opens_even_when_the_surah_has_no_ayahs(): void
    {
        $this->user = User::factory()->create(['type' => 'adult']);
        $this->user->assignRole('adult');

        $emptySurah = Surah::where('number', 2)->firstOrFail();

        $this->actingAs($this->user)
            ->get(route('adult.recite.show', ['session' => 's1']))
            ->assertOk();

        // سورة بلا آيات في القاعدة: الصفحة ما تنهار بقسمة على صفر
        $plan = MemorizationPlan::factory()->create([
            'user_id' => $this->user->id,
            'status' => 'active',
            'target_surah_id' => $emptySurah->id,
        ]);

        $item = PlanItem::factory()->create([
            'plan_id' => $plan->id,
            'surah_id' => $emptySurah->id,
            'ayah_start' => 1,
            'ayah_end' => 1,
            'ayahs_count' => 1,
        ]);

        $this->actingAs($this->user)
            ->get(route('adult.recite.show', ['session' => 's1', 'plan_item' => $item->id]))
            ->assertOk();
    }

    /** @test */
    public function a_page_range_plan_never_spans_two_surahs_in_one_task(): void
    {
        $this->user = User::factory()->create(['type' => 'adult']);
        $this->user->assignRole('adult');

        // صفحة 1 فيها الفاتحة (٧ آيات)، وصفحة 2 فيها أول آيات البقرة
        $baqarah = Surah::where('number', 2)->firstOrFail();

        foreach (range(1, 7) as $number) {
            Ayah::factory()->create([
                'surah_id' => $this->surah->id,
                'number_in_surah' => $number,
                'number_in_quran' => $number,
                'page_number' => 1,
                'juz_number' => 1,
            ]);
        }

        foreach (range(1, 7) as $number) {
            Ayah::factory()->create([
                'surah_id' => $baqarah->id,
                'number_in_surah' => $number,
                'number_in_quran' => 7 + $number,
                'page_number' => 2,
                'juz_number' => 1,
            ]);
        }

        $this->actingAs($this->user)->post(route('adult.plan.store'), [
            'name' => 'خطة صفحتين',
            'target_type' => 'page_range',
            'start_page' => 1,
            'end_page' => 2,
            'daily_target_ayahs' => 2,
            'start_date' => today()->toDateString(),
        ])->assertRedirect();

        $plan = MemorizationPlan::where('user_id', $this->user->id)->firstOrFail();

        foreach ($plan->items as $item) {
            $surahAyahs = Ayah::where('surah_id', $item->surah_id)->pluck('number_in_surah');

            // كل مهمة لازم تكون داخل سورة واحدة وبمدى آيات موجود فعلاً
            $this->assertLessThanOrEqual(
                $surahAyahs->max(),
                $item->ayah_end,
                'المهمة '.$item->id.' تنتهي بعد آخر آية في سورتها'
            );
            $this->assertGreaterThanOrEqual(
                $surahAyahs->min(),
                $item->ayah_start,
                'المهمة '.$item->id.' تبدأ قبل أول آية في سورتها'
            );
            $this->assertSame($item->ayahs_count, $item->ayah_end - $item->ayah_start + 1);
        }
    }
}
