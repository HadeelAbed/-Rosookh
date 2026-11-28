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
            'perfect_count' => 0,
            'mistakes_count' => 1,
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
}
