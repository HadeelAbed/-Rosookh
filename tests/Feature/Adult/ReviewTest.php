<?php

namespace Tests\Feature\Adult;

use App\Models\Ayah;
use App\Models\ReviewQueue;
use App\Models\Session;
use App\Models\Surah;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\SurahSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReviewTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected Surah $surah;

    protected Ayah $ayah;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
        $this->seed(SurahSeeder::class);

        $this->user = User::factory()->create(['type' => 'adult']);
        $this->user->assignRole('adult');

        $this->surah = Surah::first();

        for ($i = 1; $i <= 7; $i++) {
            Ayah::factory()->create([
                'surah_id' => $this->surah->id,
                'number_in_surah' => $i,
                'text_uthmani' => "نص الآية $i",
            ]);
        }

        $this->ayah = $this->surah->ayahs()->where('number_in_surah', 1)->first();
    }

    protected function dueReview(): ReviewQueue
    {
        return ReviewQueue::create([
            'user_id' => $this->user->id,
            'ayah_id' => $this->ayah->id,
            'due_date' => now()->toDateString(),
            'interval_days' => 1,
            'ease_factor' => 2.5,
            'repetitions' => 0,
            'status' => 'due',
        ]);
    }

    /** @test */
    public function review_page_lists_due_reviews()
    {
        $this->dueReview();

        $response = $this->actingAs($this->user)->get(route('adult.review.index'));

        $response->assertStatus(200);
        $response->assertViewIs('adult.review.index');
        $response->assertSee($this->surah->name_ar);
        $response->assertSee('قيّم مراجعتك');
    }

    /** @test */
    public function completing_a_review_pushes_its_next_due_date()
    {
        $review = $this->dueReview();

        $this->actingAs($this->user)
            ->postJson(route('api.review.complete'), [
                'review_id' => $review->id,
                'rating' => 5,
            ])
            ->assertStatus(200)
            ->assertJsonPath('interval_days', 7);

        $review->refresh();

        // «سهلة» من فاصل يوم واحد تنقلها إلى 7 أيام
        $this->assertSame(7, $review->interval_days);
        $this->assertSame(now()->addDays(7)->toDateString(), $review->due_date->toDateString());
        $this->assertSame(1, $review->repetitions);

        // لم تبقَ مستحقة اليوم
        $this->assertSame(0, ReviewQueue::where('user_id', $this->user->id)->due()->count());
    }

    /** @test */
    public function reciting_a_due_ayah_advances_its_review_instead_of_keeping_it_due()
    {
        $review = $this->dueReview();

        $session = Session::factory()->create([
            'user_id' => $this->user->id,
            'plan_id' => null,
            'type' => 'recite',
            'status' => 'in_progress',
            'started_at' => now()->subMinutes(2),
        ]);

        $this->actingAs($this->user)
            ->postJson(route('api.recite.complete'), [
                'session_id' => $session->id,
                'ratings' => [
                    ['ayah_id' => $this->ayah->id, 'rating' => 'perfect', 'revealed' => true],
                ],
            ])
            ->assertStatus(200);

        $review->refresh();

        $this->assertSame(7, $review->interval_days);
        $this->assertSame(now()->addDays(7)->toDateString(), $review->due_date->toDateString());
        $this->assertSame(1, ReviewQueue::where('user_id', $this->user->id)->count());
    }

    /** @test */
    public function recite_session_saves_even_when_no_ayah_was_rated()
    {
        $session = Session::factory()->create([
            'user_id' => $this->user->id,
            'plan_id' => null,
            'type' => 'recite',
            'status' => 'in_progress',
            'started_at' => now()->subMinutes(3),
        ]);

        // الطفل أنهى التسميع بدون ما يقيّم أي آية — الحفظ لازم ينجح
        $this->actingAs($this->user)
            ->postJson(route('api.recite.complete'), [
                'session_id' => $session->id,
                'ratings' => [],
            ])
            ->assertStatus(200);

        $session->refresh();

        $this->assertSame('completed', $session->status);
        $this->assertSame(0, $session->ayahs_count);
        $this->assertSame(0, ReviewQueue::where('user_id', $this->user->id)->count());
    }
}
