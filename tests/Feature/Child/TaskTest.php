<?php

namespace Tests\Feature\Child;

use App\Models\Ayah;
use App\Models\ChildProfile;
use App\Models\Encouragement;
use App\Models\MemorizationPlan;
use App\Models\ParentChild;
use App\Models\PlanItem;
use App\Models\ReviewQueue;
use App\Models\Session;
use App\Models\Surah;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\SurahSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class TaskTest extends TestCase
{
    use RefreshDatabase;

    protected User $child;

    protected User $parent;

    protected Surah $surah;

    protected PlanItem $planItem;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
        $this->seed(SurahSeeder::class);

        // Create parent
        $this->parent = User::factory()->create(['type' => 'parent']);
        $this->parent->assignRole('parent');

        // Create child
        $this->child = User::factory()->create(['type' => 'child']);
        $this->child->assignRole('child');
        ChildProfile::factory()->create([
            'user_id' => $this->child->id,
            'nickname' => 'بطل الاختبار',
        ]);

        // Link parent and child
        ParentChild::create([
            'parent_id' => $this->parent->id,
            'child_id' => $this->child->id,
            'status' => 'active',
            'approved_at' => now(),
        ]);

        $this->surah = Surah::first();

        // Create ayahs
        for ($i = 1; $i <= 5; $i++) {
            Ayah::factory()->create([
                'surah_id' => $this->surah->id,
                'number_in_surah' => $i,
                'text_uthmani' => "نص الآية $i",
            ]);
        }

        $plan = MemorizationPlan::factory()->create([
            'user_id' => $this->child->id,
            'status' => 'active',
            'target_surah_id' => $this->surah->id,
        ]);

        $this->planItem = PlanItem::factory()->create([
            'plan_id' => $plan->id,
            'surah_id' => $this->surah->id,
            'ayah_start' => 1,
            'ayah_end' => 3,
            'status' => 'pending',
        ]);
    }

    /** @test */
    public function child_can_access_dashboard()
    {
        $response = $this->actingAs($this->child)->get(route('child.dashboard'));

        $response->assertStatus(200);
        $response->assertViewIs('child.dashboard');
    }

    /** @test */
    public function child_dashboard_shows_current_task()
    {
        $response = $this->actingAs($this->child)->get(route('child.dashboard'));

        $response->assertStatus(200);
        $response->assertSee('بطل الاختبار');
    }

    /** @test */
    public function child_can_access_task_page()
    {
        $response = $this->actingAs($this->child)->get(route('child.task.show', $this->planItem));

        $response->assertStatus(200);
        $response->assertViewIs('child.task.show');
    }

    /** @test */
    public function task_page_has_three_steps()
    {
        $response = $this->actingAs($this->child)->get(route('child.task.show', $this->planItem));

        $response->assertStatus(200);
        $response->assertSee('استمع');
        $response->assertSee('اقرأ');
        $response->assertSee('سمّع');
    }

    /** @test */
    public function completing_a_task_saves_session_item_stars_and_review(): void
    {
        $ayahs = Ayah::where('surah_id', $this->surah->id)
            ->whereBetween('number_in_surah', [1, 3])
            ->get();

        $ratings = $ayahs->mapWithKeys(fn ($ayah, $i) => [
            $ayah->id => $i === 0 ? 'perfect' : ($i === 1 ? 'good' : 'needs_work'),
        ])->all();

        $before = $this->child->childProfile->fresh();

        $response = $this->actingAs($this->child)->postJson(route('child.task.complete', $this->planItem), [
            'ratings' => $ratings,
            'duration_seconds' => 120,
        ]);

        $response->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('summary.perfect', 1)
            ->assertJsonPath('summary.good', 1)
            ->assertJsonPath('summary.needs_work', 1)
            ->assertJsonPath('stars', 3);

        $this->assertSame('done', $this->planItem->fresh()->status);
        $this->assertNotNull($this->planItem->fresh()->completed_at);

        $this->assertDatabaseHas('sessions', [
            'user_id' => $this->child->id,
            'plan_id' => $this->planItem->plan_id,
            'status' => 'completed',
            'ayahs_count' => 3,
            'perfect_count' => 1,
            'mistakes_count' => 1,
        ]);

        $this->assertDatabaseCount('session_ayahs', 3);

        // كل آية تُسمَّع تدخل المراجعة: المتقنة بعد 3 أيام والجيدة بعد يوم والمتعثرة اليوم
        $this->assertDatabaseCount('review_queue', 3);
        $this->assertDatabaseHas('review_queue', [
            'user_id' => $this->child->id,
            'ayah_id' => $ayahs[0]->id,
            'interval_days' => 3,
        ]);
        $this->assertDatabaseHas('review_queue', [
            'user_id' => $this->child->id,
            'ayah_id' => $ayahs[2]->id,
            'interval_days' => 1,
        ]);
        $this->assertSame(
            now()->toDateString(),
            ReviewQueue::where('user_id', $this->child->id)->where('ayah_id', $ayahs[2]->id)->first()->due_date->toDateString()
        );

        $profile = $this->child->childProfile->fresh();
        $this->assertSame($before->total_stars + 3, $profile->total_stars);
        $this->assertSame($before->total_points + 12, $profile->total_points);
        $this->assertGreaterThanOrEqual(1, $profile->current_streak);
    }

    /** @test */
    public function completing_a_task_without_ratings_is_saved_as_good(): void
    {
        // الطفل ممكن يضغط «أنهيت التسميع» قبل ما يقيّم أي آية
        $this->actingAs($this->child)
            ->postJson(route('child.task.complete', $this->planItem), [])
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('summary.good', 3);

        $this->assertSame('done', $this->planItem->fresh()->status);
        $this->assertDatabaseCount('session_ayahs', 3);
    }

    /** @test */
    public function a_repeated_submission_does_not_double_the_stars(): void
    {
        // ضغطة مزدوجة أو إعادة إرسال بعد الحفظ لا تُحسب جلسة ثانية
        $payload = ['ratings' => [], 'duration_seconds' => 60];

        $this->actingAs($this->child)
            ->postJson(route('child.task.complete', $this->planItem), $payload)
            ->assertOk();

        $stars = $this->child->childProfile->fresh()->total_stars;

        $this->actingAs($this->child)
            ->postJson(route('child.task.complete', $this->planItem), $payload)
            ->assertOk()
            ->assertJsonPath('duplicate', true)
            ->assertJsonPath('stars', 0);

        $this->assertSame($stars, $this->child->childProfile->fresh()->total_stars);
        $this->assertDatabaseCount('sessions', 1);
        $this->assertDatabaseCount('session_ayahs', 3);
    }

    /** @test */
    public function listening_and_reading_are_saved_and_shown_in_progress(): void
    {
        $this->actingAs($this->child)->postJson(route('child.task.activity', $this->planItem), [
            'type' => 'listen',
            'duration_seconds' => 30,
        ])->assertOk();

        $this->actingAs($this->child)->postJson(route('child.task.activity', $this->planItem), [
            'type' => 'listen',
            'duration_seconds' => 15,
        ])->assertOk();

        $this->assertDatabaseCount('sessions', 1);
        $this->assertSame(45, Session::first()->duration_seconds);

        $this->actingAs($this->child)->postJson(route('child.task.activity', $this->planItem), [
            'type' => 'read',
            'duration_seconds' => 20,
        ])->assertOk();

        $this->assertSame(2, Session::where('user_id', $this->child->id)->count());

        $this->actingAs($this->child)->get(route('child.dashboard'))
            ->assertOk()
            ->assertSee('أنجزت اليوم')
            ->assertSee('استمعت')
            ->assertSee('قرأت');

        $this->actingAs($this->child)->get(route('child.progress.index'))
            ->assertOk()
            ->assertSee('أنجزت اليوم')
            ->assertSee($this->surah->name_ar)
            ->assertSee('آية استماع اليوم');
    }

    /** @test */
    public function parent_can_start_a_ready_made_plan(): void
    {
        $adult = User::factory()->create(['type' => 'adult']);
        $adult->assignRole('adult');
        ParentChild::create([
            'parent_id' => $adult->id,
            'child_id' => $this->child->id,
            'status' => 'active',
            'approved_at' => now(),
        ]);

        $this->actingAs($adult)
            ->post(route('adult.family.plan.ready', $this->child), ['ready_plan' => 'muawwidhat'])
            ->assertRedirect(route('adult.family.index'));

        $plan = MemorizationPlan::where('user_id', $this->child->id)->where('status', 'active')->firstOrFail();
        $this->assertNotNull($plan->target_end_date);

        $items = $plan->items()->orderBy('order_index')->get();
        $this->assertGreaterThan(0, $items->count());
        $this->assertSame(2, $items->first()->ayahs_count);
        $this->assertSame(Surah::where('number', 112)->value('id'), $items->first()->surah_id);
    }

    /** @test */
    public function parent_can_create_a_weekly_plan(): void
    {
        $adult = User::factory()->create(['type' => 'adult']);
        $adult->assignRole('adult');
        ParentChild::create([
            'parent_id' => $adult->id,
            'child_id' => $this->child->id,
            'status' => 'active',
            'approved_at' => now(),
        ]);

        $this->actingAs($adult)
            ->post(route('adult.family.plan.store', $this->child), [
                'target_surah_id' => $this->surah->id,
                'duration_days' => 7,
            ])
            ->assertRedirect(route('adult.family.index'));

        $plan = MemorizationPlan::where('user_id', $this->child->id)->where('status', 'active')->firstOrFail();
        $this->assertSame((int) ceil($this->surah->ayah_count / 7), $plan->daily_target_ayahs);
        $this->assertNotNull($plan->target_end_date);
        $this->assertStringContainsString('7 يوم', $plan->name);
    }

    /** @test */
    public function completing_another_childs_task_is_forbidden(): void
    {
        $stranger = User::factory()->create(['type' => 'child']);
        $stranger->assignRole('child');

        $this->actingAs($stranger)->postJson(route('child.task.complete', $this->planItem), [
            'ratings' => [],
        ])->assertStatus(403);

        $this->assertNotSame('done', $this->planItem->fresh()->status);
    }

    /** @test */
    public function dashboard_shows_what_was_completed_today(): void
    {
        $this->planItem->update(['status' => 'done', 'completed_at' => now()]);

        $this->actingAs($this->child)->get(route('child.dashboard'))
            ->assertOk()
            ->assertSee('أنجزت اليوم')
            ->assertSee($this->surah->name_ar);
    }

    /** @test */
    public function child_rewards_and_progress_pages_render(): void
    {
        $this->actingAs($this->child)->get(route('child.rewards.index'))
            ->assertStatus(200)
            ->assertViewIs('child.rewards.index');

        $this->actingAs($this->child)->get(route('child.progress.index'))
            ->assertStatus(200)
            ->assertViewIs('child.progress.index');
    }

    /** @test */
    public function child_tree_page_shows_all_growth_stages(): void
    {
        $this->actingAs($this->child)->get(route('child.tree.index'))
            ->assertStatus(200)
            ->assertViewIs('child.tree.index')
            ->assertSee('مراحل نمو الشجرة')
            ->assertSee('بذرة')
            ->assertSee('جنة')
            ->assertSee('أنت هنا');
    }

    /** @test */
    public function dashboard_celebrates_when_all_plans_are_completed(): void
    {
        $this->planItem->update(['status' => 'done', 'completed_at' => now()]);

        $this->actingAs($this->child)->get(route('child.dashboard'))
            ->assertOk()
            ->assertSee('أكملت كل خططك')
            ->assertSee('شاهد شجرتك');
    }

    /** @test */
    public function child_can_open_memorize_and_recite_pages_with_ayahs(): void
    {
        $this->actingAs($this->child)->get(route('child.memorize.show', $this->planItem))
            ->assertStatus(200)
            ->assertSee('نص الآية 1');

        $this->actingAs($this->child)->get(route('child.recite.show', $this->planItem))
            ->assertStatus(200)
            ->assertSee('نص الآية 1');
    }

    /** @test */
    public function parent_can_create_a_plan_for_a_linked_child(): void
    {
        $response = $this->actingAs($this->parent)
            ->post(route('parent.child.plan.store', $this->child), [
                'target_surah_id' => $this->surah->id,
                'daily_target_ayahs' => 3,
            ]);

        $response->assertRedirect(route('parent.child.show', $this->child));
        $this->assertDatabaseHas('memorization_plans', [
            'user_id' => $this->child->id,
            'target_surah_id' => $this->surah->id,
            'status' => 'active',
        ]);
        $this->assertGreaterThan(0, PlanItem::whereHas('plan', fn ($q) => $q->where('user_id', $this->child->id))->count());
    }

    /** @test */
    public function parent_cannot_create_a_plan_for_an_unlinked_child(): void
    {
        $stranger = User::factory()->create(['type' => 'child']);
        $stranger->assignRole('child');
        ChildProfile::factory()->create(['user_id' => $stranger->id]);

        $this->actingAs($this->parent)
            ->post(route('parent.child.plan.store', $stranger), [
                'target_surah_id' => $this->surah->id,
                'daily_target_ayahs' => 3,
            ])
            ->assertStatus(403);
    }

    /** @test */
    public function parent_can_send_encouragement_that_appears_on_child_dashboard(): void
    {
        $this->actingAs($this->parent)
            ->post(route('parent.child.encourage', $this->child), ['message' => 'أحسنت يا بطل'])
            ->assertRedirect();

        $encouragement = Encouragement::firstOrFail();
        $this->assertSame('أحسنت يا بطل', $encouragement->message);

        $this->actingAs($this->child)
            ->get(route('child.dashboard'))
            ->assertOk()
            ->assertSee('أحسنت يا بطل');

        $this->actingAs($this->child)
            ->post(route('child.encouragement.read', $encouragement))
            ->assertRedirect();

        $this->assertNotNull($encouragement->fresh()->read_at);
    }

    /** @test */
    public function parent_cannot_encourage_an_unlinked_child(): void
    {
        $stranger = User::factory()->create(['type' => 'child']);
        $stranger->assignRole('child');

        $this->actingAs($this->parent)
            ->post(route('parent.child.encourage', $stranger))
            ->assertStatus(403);
    }

    /** @test */
    public function parent_can_update_child_login_credentials(): void
    {
        $this->withSession(['auth.password_confirmed_at' => time()])
            ->actingAs($this->parent)
            ->post(route('parent.child.credentials', $this->child), [
                'email' => 'hero@rosookh.test',
                'password' => 'secret123',
                'password_confirmation' => 'secret123',
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $child = $this->child->fresh();
        $this->assertSame('hero@rosookh.test', $child->email);
        $this->assertTrue(Hash::check('secret123', $child->password));
    }

    /** @test */
    public function parent_cannot_access_child_dashboard()
    {
        $response = $this->actingAs($this->parent)->get(route('child.dashboard'));

        $response->assertStatus(302); // Redirect to parent dashboard
    }
}
