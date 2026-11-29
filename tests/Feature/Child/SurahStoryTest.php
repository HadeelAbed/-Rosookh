<?php

namespace Tests\Feature\Child;

use App\Models\ChildProfile;
use App\Models\Surah;
use App\Models\SurahStory;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\SurahSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SurahStoryTest extends TestCase
{
    use RefreshDatabase;

    private function child(): User
    {
        $this->seed(RolePermissionSeeder::class);

        $child = User::factory()->create(['type' => 'child', 'email_verified_at' => now()]);
        $child->assignRole('child');

        ChildProfile::factory()->create([
            'user_id' => $child->id,
            'current_level' => 1,
            'total_stars' => 0,
            'total_points' => 0,
        ]);

        return $child;
    }

    /** @test */
    public function the_child_sees_the_surah_stories_page(): void
    {
        $this->seed(SurahSeeder::class);
        $child = $this->child();

        $surah = Surah::where('number', 105)->firstOrFail();

        $story = SurahStory::create([
            'surah_id' => $surah->id,
            'tagline' => 'كيف حمى الله بيته من جيش الفيل؟',
            'story' => 'قصة الفيل التي تعلّمنا أن الله يحمي بيته.',
            'lessons' => ['الله يحمي ما يشاء'],
            'keywords' => [['word' => 'أبابيل', 'meaning' => 'جماعات متتابعة']],
            'source' => 'إعداد فريق رُسوخ',
        ]);

        $this->actingAs($child)
            ->get(route('child.surahs.index'))
            ->assertOk()
            ->assertSee($surah->name_ar)
            ->assertSee($story->tagline)
            ->assertSee('أبابيل');
    }

    /** @test */
    public function guests_cannot_open_the_stories_page(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $this->get(route('child.surahs.index'))->assertRedirect(route('login'));
    }

    /** @test */
    public function the_import_command_fills_surah_stories(): void
    {
        $this->seed(SurahSeeder::class);

        $this->artisan('quran:import-kids-content', ['--stories' => true])
            ->assertSuccessful();

        $this->assertSame(10, SurahStory::count());
        $this->assertDatabaseHas('surah_stories', ['tagline' => 'نهر في الجنة عطاءً للنبي صلى الله عليه وسلم']);
    }
}
