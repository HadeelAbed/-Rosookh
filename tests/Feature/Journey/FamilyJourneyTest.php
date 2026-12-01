<?php

namespace Tests\Feature\Journey;

use App\Models\Ayah;
use App\Models\ReviewQueue;
use App\Models\Session;
use App\Models\Surah;
use App\Models\User;
use Database\Seeders\RecitationSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\SurahSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * رحلة العائلة: ولي الأمر يضيف طفلاً ← يضع خطة ← يبدأ باسمه ← الطفل يسمّع ← يرجع لولي الأمر.
 */
class FamilyJourneyTest extends TestCase
{
    use RefreshDatabase;

    /** @test */
    public function the_family_journey_links_a_child_runs_a_task_and_returns_to_the_adult(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $this->seed(SurahSeeder::class);
        $this->seed(RecitationSeeder::class);

        $adult = User::factory()->create(['type' => 'adult']);
        $adult->assignRole('adult');

        $surah = Surah::where('number', 1)->firstOrFail();

        $ayahs = collect(range(1, 7))->map(fn ($number) => Ayah::factory()->create([
            'surah_id' => $surah->id,
            'number_in_surah' => $number,
            'text_uthmani' => 'نص الآية '.$number,
        ]));

        // 1) ولي الأمر يضيف طفلاً من نفس الجهاز
        $this->actingAs($adult)
            ->post(route('adult.family.store'), [
                'nickname' => 'سلمى',
                'birth_year' => now()->year - 8,
                'gender' => 'female',
            ])
            ->assertRedirect(route('adult.family.index'))
            ->assertSessionHasNoErrors();

        $child = User::where('type', 'child')->firstOrFail();

        $this->assertSame('سلمى', $child->childProfile->nickname);
        $this->assertTrue($child->hasRole('child'));
        $this->assertDatabaseHas('parent_child', [
            'parent_id' => $adult->id,
            'child_id' => $child->id,
            'status' => 'active',
        ]);

        // 2) خطة حفظ للطفل على سورة كاملة
        $this->actingAs($adult)
            ->post(route('adult.family.plan.store', $child), [
                'target_surah_id' => $surah->id,
                'daily_target_ayahs' => 3,
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $plan = $child->memorizationPlans()->where('status', 'active')->firstOrFail();
        $this->assertSame(3, $plan->items()->count());

        // 3) صفحة العائلة تعرض الطفل وخطته
        $this->actingAs($adult)
            ->get(route('adult.family.index'))
            ->assertOk()
            ->assertSee('سلمى');

        // 4) «ابدأ باسمه» ينقل الجلسة للطفل
        $this->post(route('adult.family.switch', $child))
            ->assertRedirect(route('child.dashboard'));

        $this->get(route('child.dashboard'))->assertOk();

        // 5) الطفل يمشي على المهمة ويكمل التسميع
        $item = $plan->getNextItem();
        $this->assertNotNull($item);

        $this->get(route('child.task.show', $item))
            ->assertOk()
            ->assertSee($surah->name_ar);

        $this->postJson(route('child.task.complete', $item), [
            'ratings' => [
                $ayahs[0]->id => 'perfect',
                $ayahs[1]->id => 'good',
                $ayahs[2]->id => 'needs_work',
            ],
            'duration_seconds' => 120,
        ])
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('summary.perfect', 1)
            ->assertJsonPath('summary.needs_work', 1);

        $this->assertSame('done', $item->fresh()->status);
        $this->assertGreaterThan(0, (int) $child->childProfile->fresh()->total_stars);

        // الآيات الثلاث دخلت دورة المراجعة (المهمة ٣ آيات)
        $this->assertSame(3, ReviewQueue::where('user_id', $child->id)->count());
        $this->assertSame(
            today()->toDateString(),
            ReviewQueue::where('user_id', $child->id)
                ->where('ayah_id', $ayahs[2]->id)
                ->firstOrFail()
                ->due_date->toDateString()
        );

        // الاستماع والقراءة نشاط تدريبي ولا يُحسب آيات محفوظة (وإلا تضاعفت أرقام التقدم)
        $this->postJson(route('child.task.activity', $item), [
            'type' => 'read',
            'duration_seconds' => 45,
        ])->assertOk();

        $this->assertSame(0, (int) Session::where('user_id', $child->id)
            ->where('type', 'memorize')
            ->latest('id')
            ->value('ayahs_count'));

        // 6) شاشات الطفل بعد المهمة
        $this->get(route('child.review.index'))->assertOk();
        $this->get(route('child.progress.index'))->assertOk();

        // 7) الرجوع لولي الأمر من داخل حساب الطفل
        $this->post(route('child.family.back'))
            ->assertRedirect(route('adult.family.index'));

        $this->get(route('adult.dashboard'))->assertOk();
        $this->get(route('adult.family.index'))->assertOk()->assertSee('سلمى');

        // 8) ولي أمر آخر لا يستطيع الدخول بحساب الطفل
        $stranger = User::factory()->create(['type' => 'adult']);
        $stranger->assignRole('adult');

        $this->actingAs($stranger)
            ->post(route('adult.family.switch', $child))
            ->assertForbidden();

        $this->actingAs($stranger)
            ->post(route('adult.family.plan.store', $child), [
                'target_surah_id' => $surah->id,
                'daily_target_ayahs' => 3,
            ])
            ->assertForbidden();
    }
}
