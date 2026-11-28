<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use App\Notifications\TwoFactorCodeEmail;
use App\Services\TwoFactorService;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class TwoFactorTest extends TestCase
{
    use RefreshDatabase;

    private const PASSWORD = 'RosookhTest!2026';

    private TwoFactorService $twoFactor;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
        $this->twoFactor = app(TwoFactorService::class);
    }

    /** @test */
    public function admin_without_two_factor_is_sent_to_security_page(): void
    {
        $admin = User::factory()->create(['type' => 'admin']);
        $admin->assignRole('admin');

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertRedirect(route('admin.security.index'));
    }

    /** @test */
    public function security_page_shows_qr_code_while_enrollment_is_pending(): void
    {
        $admin = User::factory()->create(['type' => 'admin']);
        $admin->assignRole('admin');
        $admin->forceFill(['two_factor_secret' => $this->twoFactor->generateSecret()])->save();

        $this->actingAs($admin)
            ->get(route('admin.security.index'))
            ->assertOk()
            ->assertSee('<svg', false)
            ->assertSee('مسح رمز QR', false);
    }

    /** @test */
    public function login_requires_challenge_when_two_factor_enabled(): void
    {
        $user = $this->adminWithTwoFactor();

        $this->post('/login', ['email' => $user->email, 'password' => self::PASSWORD])
            ->assertRedirect(route('two-factor.login'));

        $this->assertGuest();
    }

    /** @test */
    public function valid_code_completes_login(): void
    {
        $user = $this->adminWithTwoFactor();

        $this->post('/login', ['email' => $user->email, 'password' => self::PASSWORD]);

        $code = $this->twoFactor->codeAt($user->two_factor_secret, time());

        $this->post('/two-factor-challenge', ['code' => $code])
            ->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($user);
    }

    /** @test */
    public function invalid_code_is_rejected(): void
    {
        $user = $this->adminWithTwoFactor();

        $this->post('/login', ['email' => $user->email, 'password' => self::PASSWORD]);

        $this->post('/two-factor-challenge', ['code' => '000000'])
            ->assertSessionHasErrors('code');

        $this->assertGuest();
    }

    /** @test */
    public function recovery_code_is_single_use(): void
    {
        $user = $this->adminWithTwoFactor();

        $this->post('/login', ['email' => $user->email, 'password' => self::PASSWORD]);

        $this->post('/two-factor-challenge', ['recovery_code' => 'AAAAAA-111111'])
            ->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($user);
        $this->assertSame(['BBBBBB-222222'], $user->fresh()->two_factor_recovery_codes);
    }

    /** @test */
    public function email_method_sends_code_and_accepts_it(): void
    {
        Notification::fake();

        $user = $this->adminWithEmailMethod();

        $this->post('/login', ['email' => $user->email, 'password' => self::PASSWORD])
            ->assertRedirect(route('two-factor.login'));

        $code = null;
        Notification::assertSentTo($user, TwoFactorCodeEmail::class, function (TwoFactorCodeEmail $notification) use (&$code) {
            $code = $notification->code();

            return true;
        });

        $this->post('/two-factor-challenge', ['code' => $code])
            ->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($user);
    }

    /** @test */
    public function email_method_rejects_wrong_code(): void
    {
        Notification::fake();

        $user = $this->adminWithEmailMethod();

        $this->post('/login', ['email' => $user->email, 'password' => self::PASSWORD]);

        $this->post('/two-factor-challenge', ['code' => '000000'])
            ->assertSessionHasErrors('code');

        $this->assertGuest();
    }

    /** @test */
    public function email_method_requires_verified_email_to_enable(): void
    {
        $admin = User::factory()->create(['type' => 'admin', 'email_verified_at' => null]);
        $admin->assignRole('admin');

        $this->actingAs($admin)
            ->post(route('admin.security.email'))
            ->assertSessionHas('error');

        $this->assertNull($admin->fresh()->two_factor_method);
    }

    private function adminWithEmailMethod(): User
    {
        $user = User::factory()->create([
            'type' => 'admin',
            'password' => bcrypt(self::PASSWORD),
            'email_verified_at' => now(),
        ]);
        $user->assignRole('admin');
        $user->forceFill(['two_factor_method' => 'email'])->save();

        return $user->fresh();
    }

    private function adminWithTwoFactor(): User
    {
        $user = User::factory()->create([
            'type' => 'admin',
            'password' => bcrypt(self::PASSWORD),
        ]);
        $user->assignRole('admin');

        $user->forceFill([
            'two_factor_secret' => $this->twoFactor->generateSecret(),
            'two_factor_confirmed_at' => now(),
            'two_factor_recovery_codes' => ['AAAAAA-111111', 'BBBBBB-222222'],
        ])->save();

        return $user->fresh();
    }
}
