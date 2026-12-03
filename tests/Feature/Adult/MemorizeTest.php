<?php

namespace Tests\Feature\Adult;

use App\Models\AdultProfile;
use App\Models\Ayah;
use App\Models\MemorizationPlan;
use App\Models\PlanItem;
use App\Models\Session;
use App\Models\Surah;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\SurahSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MemorizeTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected Surah $surah;

    protected MemorizationPlan $plan;

    protected PlanItem $planItem;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
        $this->seed(SurahSeeder::class);

        $this->user = User::factory()->create(['type' => 'adult']);
        $this->user->assignRole('adult');

        $this->surah = Surah::first();

        // Create ayahs for the surah
        for ($i = 1; $i <= 7; $i++) {
            Ayah::factory()->create([
                'surah_id' => $this->surah->id,
                'number_in_surah' => $i,
                'text_uthmani' => "نص الآية $i",
            ]);
        }

        $this->plan = MemorizationPlan::factory()->create([
            'user_id' => $this->user->id,
            'status' => 'active',
            'target_surah_id' => $this->surah->id,
        ]);

        $this->planItem = PlanItem::factory()->create([
            'plan_id' => $this->plan->id,
            'surah_id' => $this->surah->id,
            'ayah_start' => 1,
            'ayah_end' => 3,
            'status' => 'pending',
        ]);
    }

    /** @test */
    public function adult_can_access_memorize_page()
    {
        $response = $this->actingAs($this->user)->get(route('adult.memorize.show', $this->planItem));

        $response->assertStatus(200);
        $response->assertViewIs('adult.memorize.show');
    }

    /** @test */
    public function memorize_page_shows_correct_ayahs()
    {
        $response = $this->actingAs($this->user)->get(route('adult.memorize.show', $this->planItem));

        $response->assertStatus(200);
        $response->assertSee('آية 1');
        $response->assertSee('آية 2');
        $response->assertSee('آية 3');
    }

    /** @test */
    public function adult_can_start_memorize_session()
    {
        $response = $this->actingAs($this->user)->post(route('api.memorize.start'), [
            'plan_item_id' => $this->planItem->id,
        ]);

        $response->assertStatus(200);
        $this->assertDatabaseHas('sessions', [
            'user_id' => $this->user->id,
            'plan_id' => $this->plan->id,
            'type' => 'memorize',
        ]);
    }

    /** @test */
    public function completing_memorize_session_updates_dashboard_numbers()
    {
        AdultProfile::create(['user_id' => $this->user->id]);

        $session = Session::factory()->create([
            'user_id' => $this->user->id,
            'plan_id' => $this->plan->id,
            'type' => 'memorize',
            'status' => 'in_progress',
            'ayahs_count' => 0,
            'started_at' => now()->subMinutes(5),
            'ended_at' => null,
        ]);

        $this->planItem->update(['status' => 'in_progress']);
        $ayah = $this->surah->ayahs()->where('number_in_surah', 1)->first();

        $this->actingAs($this->user)->post(route('api.memorize.ayah-status'), [
            'session_id' => $session->id,
            'ayah_id' => $ayah->id,
            'status' => 'needs_review',
        ])->assertStatus(200);

        $this->actingAs($this->user)->post(route('api.memorize.complete'), [
            'session_id' => $session->id,
        ])->assertStatus(200);

        $session->refresh();
        $this->assertSame('completed', $session->status);
        $this->assertGreaterThan(0, $session->ayahs_count);

        $this->assertDatabaseHas('plan_items', [
            'id' => $this->planItem->id,
            'status' => 'needs_review',
        ]);

        $this->assertDatabaseHas('review_queue', [
            'user_id' => $this->user->id,
            'ayah_id' => $ayah->id,
        ]);

        $this->assertSame(1, $this->user->adultProfile()->first()->current_streak);
    }

    /** @test */
    public function completing_a_session_without_recorded_ayahs_is_rejected()
    {
        $session = Session::factory()->create([
            'user_id' => $this->user->id,
            'plan_id' => $this->plan->id,
            'type' => 'memorize',
            'status' => 'in_progress',
            'started_at' => now()->subMinutes(3),
        ]);

        $this->planItem->update(['status' => 'in_progress']);

        $this->actingAs($this->user)->postJson(route('api.memorize.complete'), [
            'session_id' => $session->id,
            'perfect_count' => 3,
            'mistakes_count' => 0,
        ])->assertStatus(422);

        $this->assertSame('in_progress', $session->fresh()->status);
        $this->assertSame('in_progress', $this->planItem->fresh()->status);
    }

    /** @test */
    public function client_counts_cannot_complete_a_plan_item()
    {
        AdultProfile::create(['user_id' => $this->user->id]);

        $session = Session::factory()->create([
            'user_id' => $this->user->id,
            'plan_id' => $this->plan->id,
            'type' => 'memorize',
            'status' => 'in_progress',
            'started_at' => now()->subMinutes(4),
        ]);

        $this->planItem->update(['status' => 'in_progress']);

        $ayah = $this->surah->ayahs()->where('number_in_surah', 1)->firstOrFail();

        $this->actingAs($this->user)->postJson(route('api.memorize.ayah-status'), [
            'session_id' => $session->id,
            'ayah_id' => $ayah->id,
            'status' => 'memorized',
            'is_perfect' => true,
        ])->assertOk();

        // العميل يزعم إتمام ثلاث آيات، والخادم يعرف أنه سُجّلت واحدة فقط
        $this->actingAs($this->user)->postJson(route('api.memorize.complete'), [
            'session_id' => $session->id,
            'perfect_count' => 3,
            'mistakes_count' => 0,
        ])->assertOk();

        $session->refresh();
        $this->assertSame(1, $session->ayahs_count);
        $this->assertSame(1, $session->perfect_count);
        $this->assertSame(0, $session->mistakes_count);

        $this->assertDatabaseHas('plan_items', [
            'id' => $this->planItem->id,
            'status' => 'needs_review',
        ]);
    }

    /** @test */
    public function cannot_mark_an_ayah_outside_the_plan_item_range()
    {
        $session = Session::factory()->create([
            'user_id' => $this->user->id,
            'plan_id' => $this->plan->id,
            'type' => 'memorize',
            'status' => 'in_progress',
            'started_at' => now()->subMinutes(2),
        ]);

        $this->planItem->update(['status' => 'in_progress']);

        $outside = $this->surah->ayahs()->where('number_in_surah', 5)->firstOrFail();

        $this->actingAs($this->user)->postJson(route('api.memorize.ayah-status'), [
            'session_id' => $session->id,
            'ayah_id' => $outside->id,
            'status' => 'memorized',
            'is_perfect' => true,
        ])->assertStatus(422);

        $this->assertDatabaseMissing('session_ayahs', [
            'session_id' => $session->id,
            'ayah_id' => $outside->id,
        ]);
    }

    /** @test */
    public function memorize_session_tracks_ayah_status()
    {
        $session = Session::factory()->create([
            'user_id' => $this->user->id,
            'plan_id' => $this->plan->id,
            'type' => 'memorize',
            'status' => 'in_progress',
        ]);

        $ayah = $this->surah->ayahs()->where('number_in_surah', 1)->first();

        $response = $this->actingAs($this->user)->post(route('api.memorize.ayah-status'), [
            'session_id' => $session->id,
            'ayah_id' => $ayah->id,
            'status' => 'memorized',
        ]);

        $response->assertStatus(200);
        $this->assertDatabaseHas('session_ayahs', [
            'session_id' => $session->id,
            'ayah_id' => $ayah->id,
            'status' => 'memorized',
        ]);
    }

    /** @test */
    public function recite_range_cannot_end_before_it_starts()
    {
        $response = $this->actingAs($this->user)->postJson(route('api.recite.start'), [
            'surah_id' => $this->surah->id,
            'ayah_start' => 5,
            'ayah_end' => 2,
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors('ayah_end');
        $this->assertDatabaseCount('sessions', 0);
    }

    /** @test */
    public function creating_a_new_plan_pauses_the_previous_active_one()
    {
        $response = $this->actingAs($this->user)->post(route('adult.plan.store'), [
            'name' => 'خطة جديدة',
            'target_type' => 'surah',
            'target_surah_id' => $this->surah->id,
            'start_date' => now()->toDateString(),
        ]);

        $response->assertRedirect();
        $this->assertSame('paused', $this->plan->fresh()->status);
        $this->assertSame(1, $this->user->memorizationPlans()->where('status', 'active')->count());
    }
}
