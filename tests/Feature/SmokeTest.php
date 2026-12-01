<?php

namespace Tests\Feature;

use App\Models\Ayah;
use App\Models\ChildProfile;
use App\Models\MemorizationPlan;
use App\Models\ParentChild;
use App\Models\PlanItem;
use App\Models\Surah;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\SurahSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * فحص شامل: كل صفحة في الموقع تُفتح لكل دور، والصلاحيات تمنع غير المخوّلين.
 */
class SmokeTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected User $adult;

    protected User $parent;

    protected User $child;

    protected Surah $surah;

    protected PlanItem $planItem;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
        $this->seed(SurahSeeder::class);

        $this->admin = User::factory()->create(['type' => 'admin']);
        $this->admin->assignRole('admin');
        $this->admin->forceFill([
            'two_factor_secret' => 'JBSWY3DPEHPK3PXP',
            'two_factor_confirmed_at' => now(),
        ])->save();

        $this->adult = User::factory()->create(['type' => 'adult']);
        $this->adult->assignRole('adult');

        $this->parent = User::factory()->create(['type' => 'parent']);
        $this->parent->assignRole('parent');

        $this->child = User::factory()->child()->create();
        $this->child->assignRole('child');
        ChildProfile::factory()->create(['user_id' => $this->child->id]);

        ParentChild::create([
            'parent_id' => $this->parent->id,
            'child_id' => $this->child->id,
            'status' => 'active',
            'approved_at' => now(),
        ]);

        $this->surah = Surah::firstOrFail();

        foreach (range(1, 3) as $number) {
            Ayah::factory()->create([
                'surah_id' => $this->surah->id,
                'number_in_surah' => $number,
                'text_uthmani' => "نص الآية $number",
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
    public function public_pages_open_for_guests(): void
    {
        foreach ([
            route('home'),
            route('login'),
            route('register'),
            route('password.request'),
        ] as $url) {
            $this->get($url)->assertOk();
        }
    }

    /** @test */
    public function protected_pages_redirect_guests_to_login(): void
    {
        foreach ([
            route('adult.dashboard'),
            route('parent.dashboard'),
            route('child.dashboard'),
            route('admin.dashboard'),
            route('profile.edit'),
        ] as $url) {
            $this->get($url)->assertRedirect(route('login'));
        }
    }

    /** @test */
    public function every_adult_page_opens(): void
    {
        $plan = MemorizationPlan::factory()->create([
            'user_id' => $this->adult->id,
            'status' => 'active',
            'target_surah_id' => $this->surah->id,
        ]);

        $item = PlanItem::factory()->create([
            'plan_id' => $plan->id,
            'surah_id' => $this->surah->id,
            'ayah_start' => 1,
            'ayah_end' => 2,
        ]);

        $pages = [
            route('adult.dashboard'),
            route('adult.plan.index'),
            route('adult.plan.create'),
            route('adult.plan.show', $plan),
            route('adult.memorize.show', ['planItem' => $item]),
            route('adult.recite.show', ['session' => 's1']),
            route('adult.review.index'),
            route('adult.progress.index'),
            route('adult.library.index'),
            route('adult.library.saved'),
            route('adult.library.surah', $this->surah->number),
            route('adult.family.index'),
            route('adult.settings.index'),
            route('profile.edit'),
        ];

        foreach ($pages as $url) {
            $this->actingAs($this->adult)->get($url)->assertOk();
        }
    }

    /** @test */
    public function the_security_policy_allows_webassembly_for_the_tasmee_engine(): void
    {
        $policy = $this->get(route('login'))->assertOk()->headers->get('Content-Security-Policy');

        $this->assertStringContainsString("'wasm-unsafe-eval'", (string) $policy);
        $this->assertStringContainsString("'wasm-unsafe-eval' blob:", (string) $policy);
        $this->assertStringContainsString("worker-src 'self' blob:", (string) $policy);
    }

    /** @test */
    public function the_recite_page_offers_the_on_device_engine(): void
    {
        $this->actingAs($this->adult)
            ->get(route('adult.recite.show', ['session' => 's1']))
            ->assertOk()
            ->assertSee('tilawa-pilot', false)
            ->assertSee('data-tilawa-start', false)
            ->assertSee('Tilawa — CC BY 4.0', false);
    }

    /** @test */
    public function every_parent_page_opens(): void
    {
        $pages = [
            route('parent.dashboard'),
            route('parent.children.index'),
            route('parent.child.show', $this->child),
            route('parent.child.progress', $this->child),
            route('parent.child.sessions', $this->child),
        ];

        foreach ($pages as $url) {
            $this->actingAs($this->parent)->get($url)->assertOk();
        }
    }

    /** @test */
    public function every_child_page_opens(): void
    {
        $pages = [
            route('child.dashboard'),
            route('child.task.show', $this->planItem),
            route('child.task.show', ['planItem' => $this->planItem, 'step' => 2]),
            route('child.task.show', ['planItem' => $this->planItem, 'step' => 3]),
            route('child.memorize.show', $this->planItem),
            route('child.recite.show', $this->planItem),
            route('child.rewards.index'),
            route('child.progress.index'),
            route('child.tree.index'),
            route('child.review.index'),
        ];

        foreach ($pages as $url) {
            $this->actingAs($this->child)->get($url)->assertOk();
        }
    }

    /** @test */
    public function every_admin_page_opens(): void
    {
        $pages = [
            route('admin.dashboard'),
            route('admin.security.index'),
            route('admin.users.index'),
            route('admin.users.create'),
            route('admin.users.edit', $this->adult),
            route('admin.surahs.index'),
            route('admin.surahs.ayahs', $this->surah),
            route('admin.recitations.index'),
            route('admin.recitations.create'),
            route('admin.settings.index'),
            route('admin.reports.index'),
            route('admin.reports.students'),
            route('admin.feedback.index'),
        ];

        foreach ($pages as $url) {
            $this->actingAs($this->admin)->get($url)->assertOk();
        }
    }

    /** @test */
    public function quran_api_endpoints_respond(): void
    {
        foreach ([
            route('api.quran.surahs'),
            route('api.quran.surah', $this->surah->number),
            route('api.quran.surah.audio', $this->surah->number),
            route('api.quran.ayah', Ayah::first()),
            route('api.quran.juz', 1),
            route('api.quran.page', 1),
            route('api.quran.recitations'),
        ] as $url) {
            $this->getJson($url)->assertOk();
        }
    }

    /** @test */
    public function roles_cannot_open_each_others_areas(): void
    {
        // ولي الأمر لا يفتح لوحة الطفل ولا الإدارة
        $this->actingAs($this->parent)->get(route('child.dashboard'))->assertRedirect();
        $this->actingAs($this->parent)->get(route('admin.dashboard'))->assertRedirect();

        // الطفل لا يفتح لوحة الكبار ولا الإدارة ولا صفحات ولي الأمر
        $this->actingAs($this->child)->get(route('adult.dashboard'))->assertRedirect();
        $this->actingAs($this->child)->get(route('admin.dashboard'))->assertRedirect();
        $this->actingAs($this->child)->get(route('parent.dashboard'))->assertRedirect();

        // الكبار لا يفتحون الإدارة
        $this->actingAs($this->adult)->get(route('admin.dashboard'))->assertRedirect();
    }

    /** @test */
    public function admin_without_second_factor_is_sent_to_security_page(): void
    {
        $admin = User::factory()->create(['type' => 'admin']);
        $admin->assignRole('admin');

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertRedirect(route('admin.security.index'));
    }

    /** @test */
    public function parent_cannot_open_a_stranger_child(): void
    {
        $stranger = User::factory()->child()->create();
        $stranger->assignRole('child');
        ChildProfile::factory()->create(['user_id' => $stranger->id]);

        $this->actingAs($this->parent)->get(route('parent.child.show', $stranger))->assertForbidden();
        $this->actingAs($this->parent)->get(route('parent.child.progress', $stranger))->assertForbidden();
        $this->actingAs($this->parent)->get(route('parent.child.sessions', $stranger))->assertForbidden();
    }

    /** @test */
    public function child_cannot_open_another_childs_task(): void
    {
        $stranger = User::factory()->child()->create();
        $stranger->assignRole('child');

        $this->actingAs($stranger)->get(route('child.task.show', $this->planItem))->assertForbidden();
        $this->actingAs($stranger)->get(route('child.memorize.show', $this->planItem))->assertForbidden();
        $this->actingAs($stranger)->get(route('child.recite.show', $this->planItem))->assertForbidden();
    }

    /** @test */
    public function adult_cannot_open_another_adults_plan(): void
    {
        $plan = MemorizationPlan::factory()->create([
            'user_id' => $this->adult->id,
            'status' => 'active',
            'target_surah_id' => $this->surah->id,
        ]);

        $stranger = User::factory()->create(['type' => 'adult']);
        $stranger->assignRole('adult');

        $this->actingAs($stranger)->get(route('adult.plan.show', $plan))->assertForbidden();
    }

    /** @test */
    public function inactive_accounts_cannot_log_in(): void
    {
        $inactive = User::factory()->inactive()->create([
            'email' => 'sleeping@rosookh.test',
            'password' => 'password123',
        ]);

        $this->post(route('login'), [
            'email' => $inactive->email,
            'password' => 'password123',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    /** @test */
    public function adult_can_register_and_lands_on_dashboard(): void
    {
        $this->post(route('register'), [
            'name' => 'مستخدم جديد',
            'email' => 'new@rosookh.test',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'type' => 'adult',
            'terms' => 'on',
        ])->assertRedirect();

        $user = User::where('email', 'new@rosookh.test')->firstOrFail();
        $this->assertAuthenticatedAs($user);
        $this->assertSame('adult', $user->type);
    }

    /** @test */
    public function child_credentials_cannot_take_an_existing_parent_email(): void
    {
        $this->actingAs($this->parent)
            ->post(route('parent.child.credentials', $this->child), [
                'email' => $this->adult->email,
                'password' => 'secret123',
                'password_confirmation' => 'secret123',
            ])
            ->assertSessionHasErrors('email');

        $this->assertNotSame($this->adult->email, $this->child->fresh()->email);
    }

    /** @test */
    public function health_check_and_missing_page(): void
    {
        $this->get('/up')->assertOk();
        $this->get('/no-such-page')->assertNotFound();
    }
}
