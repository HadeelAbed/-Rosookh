<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use App\Notifications\VerifyEmailArabic;
use App\Notifications\WelcomeEmail;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
    }

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'هديل',
            'email' => 'parent@rosookh.test',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'terms' => '1',
        ], $overrides);
    }

    /** @test */
    public function an_adult_can_register_without_any_child_details(): void
    {
        $this->post('/register', $this->payload(['type' => 'adult']))
            ->assertRedirect(route('adult.dashboard'))
            ->assertSessionHasNoErrors();

        $this->assertAuthenticated();
        $this->assertSame('adult', User::firstWhere('email', 'parent@rosookh.test')->type);
        $this->assertDatabaseCount('child_profiles', 0);
    }

    /** @test */
    public function registration_sends_verification_but_not_the_welcome_email(): void
    {
        Notification::fake();

        $this->post('/register', $this->payload(['type' => 'adult']))
            ->assertSessionHasNoErrors();

        $user = User::firstWhere('email', 'parent@rosookh.test');

        Notification::assertSentTo($user, VerifyEmailArabic::class);
        // الترحيب يُرسل بعد تأكيد البريد فقط، لا لحظة التسجيل
        Notification::assertNotSentTo($user, WelcomeEmail::class);
    }

    /** @test */
    public function a_parent_can_register_without_child_details_and_add_a_child_after_login(): void
    {
        $this->post('/register', $this->payload(['type' => 'parent']))
            ->assertRedirect(route('parent.dashboard'))
            ->assertSessionHasNoErrors();

        $parent = User::firstWhere('email', 'parent@rosookh.test');
        $this->assertSame('parent', $parent->type);
        $this->assertDatabaseCount('child_profiles', 0);

        // الحسابات الجديدة تحتاج تأكيد البريد قبل دخول لوحة التحكم
        $parent->markEmailAsVerified();

        $this->actingAs($parent->fresh());

        $this->get(route('parent.dashboard'))
            ->assertOk()
            ->assertSee('لا توجد حسابات مرتبطة');

        $this->post(route('parent.children.create'), [
            'nickname' => 'أحمد',
            'birth_year' => now()->year - 8,
            'email' => 'ahmad@rosookh.test',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertSessionHasNoErrors();

        $child = User::firstWhere('email', 'ahmad@rosookh.test');
        $this->assertNotNull($child);
        $this->assertSame('child', $child->type);
        $this->assertTrue($child->hasRole('child'));
        $this->assertSame('أحمد', $child->childProfile->nickname);
        $this->assertDatabaseHas('parent_child', [
            'parent_id' => $parent->id,
            'child_id' => $child->id,
            'status' => 'active',
        ]);
    }

    /** @test */
    public function a_parent_can_still_register_with_child_details_filled_in(): void
    {
        $this->post('/register', $this->payload([
            'type' => 'parent',
            'child_nickname' => 'سلمى',
            'child_birth_year' => now()->year - 7,
        ]))->assertRedirect(route('parent.dashboard'))->assertSessionHasNoErrors();

        $child = User::firstWhere('type', 'child');
        $this->assertNotNull($child);
        $this->assertSame('سلمى', $child->childProfile->nickname);
    }
}
