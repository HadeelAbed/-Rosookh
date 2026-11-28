<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    /** @test */
    public function forgot_password_page_opens(): void
    {
        $this->get(route('password.request'))->assertOk();
    }

    /** @test */
    public function reset_link_is_stored_and_mailed(): void
    {
        Notification::fake();

        $user = User::factory()->create(['email' => 'forgetful@rosookh.test']);

        $this->post(route('password.email'), ['email' => $user->email])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('status');

        $this->assertDatabaseHas('password_reset_tokens', ['email' => $user->email]);
        Notification::assertSentTo($user, ResetPassword::class);
    }

    /** @test */
    public function unknown_email_gets_an_error_and_no_token(): void
    {
        Notification::fake();

        $this->post(route('password.email'), ['email' => 'ghost@rosookh.test'])
            ->assertSessionHasErrors('email');

        $this->assertDatabaseCount('password_reset_tokens', 0);
    }

    /** @test */
    public function password_can_be_reset_with_a_valid_token(): void
    {
        $user = User::factory()->create(['email' => 'reset-me@rosookh.test']);
        $token = Password::createToken($user);

        $this->post(route('password.update'), [
            'token' => $token,
            'email' => $user->email,
            'password' => 'BrandNewPass123!',
            'password_confirmation' => 'BrandNewPass123!',
        ])->assertRedirect(route('login'));

        $this->assertTrue(Hash::check('BrandNewPass123!', $user->fresh()->password));

        // الرمز يُستهلك بعد الاستخدام
        $this->assertDatabaseCount('password_reset_tokens', 0);

        // صفحة الدخول تُظهر تأكيداً بعد التحويل
        $this->get(route('login'))->assertOk()->assertSee('تم تغيير كلمة المرور بنجاح', false);
    }

    /** @test */
    public function reset_with_a_bad_token_keeps_the_old_password(): void
    {
        $user = User::factory()->create(['email' => 'bad-token@rosookh.test']);
        $original = $user->password;

        $this->post(route('password.update'), [
            'token' => 'not-a-real-token',
            'email' => $user->email,
            'password' => 'BrandNewPass123!',
            'password_confirmation' => 'BrandNewPass123!',
        ])->assertSessionHasErrors('email');

        $this->assertSame($original, $user->fresh()->password);
    }

    /** @test */
    public function reset_regenerates_the_remember_token(): void
    {
        $user = User::factory()->create(['email' => 'session-check@rosookh.test']);
        $token = Password::createToken($user);
        $before = $user->remember_token;

        $this->post(route('password.update'), [
            'token' => $token,
            'email' => $user->email,
            'password' => 'BrandNewPass123!',
            'password_confirmation' => 'BrandNewPass123!',
        ])->assertRedirect(route('login'));

        $this->assertNotSame($before, $user->fresh()->remember_token);
    }
}
