<?php

namespace Tests\Feature;

use App\Models\Feedback;
use App\Models\User;
use App\Notifications\NewFeedbackReceived;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class FeedbackTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
    }

    /** @test */
    public function an_authenticated_user_can_send_feedback(): void
    {
        $user = User::factory()->create(['type' => 'adult']);
        $user->assignRole('adult');

        $this->actingAs($user)
            ->from(route('adult.dashboard'))
            ->post(route('feedback.store'), [
                'type' => 'suggestion',
                'message' => 'أقترح إضافة تذكير يومي بالمراجعة',
                'email' => 'user@example.com',
                'page_url' => 'http://localhost/dashboard',
            ])
            ->assertRedirect(route('adult.dashboard'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('feedback', [
            'user_id' => $user->id,
            'type' => 'suggestion',
            'status' => 'new',
            'email' => 'user@example.com',
        ]);
    }

    /** @test */
    public function the_site_owner_receives_new_feedback_by_email(): void
    {
        Notification::fake();
        config(['feedback.notify_email' => 'owner@example.com']);

        $user = User::factory()->create(['type' => 'adult']);
        $user->assignRole('adult');

        $this->actingAs($user)
            ->post(route('feedback.store'), [
                'type' => 'problem',
                'message' => 'زر التشغيل لا يعمل في صفحة السورة',
            ])
            ->assertSessionHas('success');

        Notification::assertSentOnDemand(
            NewFeedbackReceived::class,
            fn ($notification, $channels, $notifiable) => $notifiable->routes['mail'] === 'owner@example.com'
        );
    }

    /** @test */
    public function feedback_message_is_required_and_must_be_meaningful(): void
    {
        $user = User::factory()->create(['type' => 'adult']);
        $user->assignRole('adult');

        $this->actingAs($user)
            ->post(route('feedback.store'), ['type' => 'problem', 'message' => 'لا'])
            ->assertSessionHasErrors('message');

        $this->assertDatabaseCount('feedback', 0);
    }

    /** @test */
    public function the_feedback_widget_is_shown_on_the_dashboard(): void
    {
        $user = User::factory()->create(['type' => 'adult']);
        $user->assignRole('adult');

        $this->actingAs($user)
            ->get(route('adult.dashboard'))
            ->assertOk()
            ->assertSee('رأيك يهمنا')
            ->assertSee(route('feedback.store'), false);
    }

    /** @test */
    public function admins_can_read_feedback_and_mark_it_as_read(): void
    {
        $admin = User::factory()->create(['type' => 'admin']);
        $admin->assignRole('admin');
        $admin->forceFill([
            'two_factor_secret' => 'JBSWY3DPEHPK3PXP',
            'two_factor_confirmed_at' => now(),
        ])->save();

        $feedback = Feedback::create([
            'name' => 'سارة',
            'email' => 'sara@example.com',
            'type' => 'problem',
            'message' => 'زر التشغيل لا يعمل في صفحة السورة',
            'status' => 'new',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.feedback.index'))
            ->assertOk()
            ->assertSee('زر التشغيل لا يعمل في صفحة السورة');

        $this->actingAs($admin)
            ->patch(route('admin.feedback.update', $feedback), ['status' => 'read'])
            ->assertSessionHas('success');

        $this->assertSame('read', $feedback->fresh()->status);
    }

    /** @test */
    public function non_admins_cannot_read_feedback(): void
    {
        $user = User::factory()->create(['type' => 'adult']);
        $user->assignRole('adult');

        $this->actingAs($user)
            ->get(route('admin.feedback.index'))
            ->assertRedirect(route('adult.dashboard'));
    }
}
