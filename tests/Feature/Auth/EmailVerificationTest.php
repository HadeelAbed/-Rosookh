<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use App\Notifications\VerifyEmailArabic;
use App\Notifications\WelcomeEmail;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class EmailVerificationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
    }

    private function unverifiedUser(string $type = 'adult'): User
    {
        $user = User::factory()->unverified()->create(['type' => $type]);
        $user->assignRole($type);

        return $user;
    }

    private function verificationUrl(User $user): string
    {
        return URL::temporarySignedRoute(
            'verification.verify',
            now()->addMinutes(60),
            ['id' => $user->id, 'hash' => sha1($user->email)]
        );
    }

    /** @test */
    public function registration_sends_the_arabic_verification_email(): void
    {
        Notification::fake();

        $this->post('/register', [
            'name' => 'يوسف',
            'email' => 'yousef@rosookh.test',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'type' => 'adult',
            'terms' => '1',
        ])->assertSessionHasNoErrors();

        Notification::assertSentTo(
            User::firstWhere('email', 'yousef@rosookh.test'),
            VerifyEmailArabic::class
        );
    }

    /** @test */
    public function unverified_adult_is_sent_to_the_verification_notice(): void
    {
        $user = $this->unverifiedUser();

        $this->actingAs($user)
            ->get(route('adult.dashboard'))
            ->assertRedirect(route('verification.notice'));

        $this->actingAs($user)
            ->get(route('verification.notice'))
            ->assertOk()
            ->assertSee('تأكيد بريدك الإلكتروني');
    }

    /** @test */
    public function unverified_parent_is_sent_to_the_verification_notice(): void
    {
        $user = $this->unverifiedUser('parent');

        $this->actingAs($user)
            ->get(route('parent.dashboard'))
            ->assertRedirect(route('verification.notice'));
    }

    /** @test */
    public function verifying_the_email_sends_the_welcome_email_exactly_once(): void
    {
        Notification::fake();

        $user = $this->unverifiedUser();

        $this->actingAs($user)
            ->get($this->verificationUrl($user))
            ->assertRedirect(route('adult.dashboard').'?verified=1');

        $this->assertTrue($user->fresh()->hasVerifiedEmail());
        Notification::assertSentToTimes($user->fresh(), WelcomeEmail::class, 1);

        // فتح رابط التأكيد مرة أخرى لا يُرسل ترحيباً ثانياً
        $this->actingAs($user->fresh())->get($this->verificationUrl($user->fresh()));
        Notification::assertSentToTimes($user->fresh(), WelcomeEmail::class, 1);

        $this->actingAs($user->fresh())
            ->get(route('adult.dashboard'))
            ->assertOk();
    }

    /** @test */
    public function child_accounts_are_not_blocked_by_email_verification(): void
    {
        $child = User::factory()->unverified()->child()->create();
        $child->assignRole('child');

        $this->actingAs($child)
            ->get(route('child.dashboard'))
            ->assertOk();
    }
}
