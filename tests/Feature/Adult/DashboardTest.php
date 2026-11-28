<?php

namespace Tests\Feature\Adult;

use App\Models\MemorizationPlan;
use App\Models\PlanItem;
use App\Models\Recitation;
use App\Models\Session;
use App\Models\Surah;
use App\Models\User;
use Database\Seeders\RecitationSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\SurahSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected Surah $surah;

    protected Recitation $recitation;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
        $this->seed(SurahSeeder::class);
        $this->seed(RecitationSeeder::class);

        $this->user = User::factory()->create(['type' => 'adult']);
        $this->user->assignRole('adult');

        $this->surah = Surah::first();
        $this->recitation = Recitation::where('is_default', true)->first();
    }

    /** @test */
    public function adult_can_access_dashboard()
    {
        $response = $this->actingAs($this->user)->get(route('adult.dashboard'));

        $response->assertStatus(200);
        $response->assertViewIs('adult.dashboard');
    }

    /** @test */
    public function dashboard_shows_active_plan_progress()
    {
        $plan = MemorizationPlan::factory()->create([
            'user_id' => $this->user->id,
            'status' => 'active',
            'name' => 'خطة اختبار',
        ]);

        PlanItem::factory()->count(3)->create([
            'plan_id' => $plan->id,
            'surah_id' => $this->surah->id,
            'status' => 'pending',
        ]);

        $response = $this->actingAs($this->user)->get(route('adult.dashboard'));

        $response->assertStatus(200);
        $response->assertSee('خطة اختبار');
    }

    /** @test */
    public function dashboard_shows_today_sessions()
    {
        Session::factory()->create([
            'user_id' => $this->user->id,
            'type' => 'memorize',
            'status' => 'completed',
            'ayahs_count' => 5,
            'started_at' => now(),
        ]);

        $response = $this->actingAs($this->user)->get(route('adult.dashboard'));

        $response->assertStatus(200);
        $response->assertSee('حفظ');
    }

    /** @test */
    public function non_adult_cannot_access_adult_dashboard()
    {
        $child = User::factory()->create(['type' => 'child']);
        $child->assignRole('child');

        $response = $this->actingAs($child)->get(route('adult.dashboard'));

        $response->assertStatus(302); // Redirect to child dashboard
    }
}
