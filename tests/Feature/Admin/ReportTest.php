<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
    }

    /** @test */
    public function admin_sees_platform_totals(): void
    {
        $admin = User::factory()->create(['type' => 'admin']);
        $admin->assignRole('admin');
        $admin->forceFill([
            'two_factor_secret' => 'JBSWY3DPEHPK3PXP',
            'two_factor_confirmed_at' => now(),
        ])->save();

        User::factory()->count(2)->create(['type' => 'adult']);
        User::factory()->create(['type' => 'child']);

        $this->actingAs($admin)
            ->get(route('admin.reports.index'))
            ->assertOk()
            ->assertViewHas('stats', fn (array $stats) => $stats['total_users'] === 4
                && $stats['active_users'] === 4)
            ->assertSee('إجمالي المستخدمين', false)
            ->assertSee('التسجيلات (آخر 6 أشهر)', false);
    }

    /** @test */
    public function non_admin_cannot_open_reports(): void
    {
        $adult = User::factory()->create(['type' => 'adult']);
        $adult->assignRole('adult');

        $this->actingAs($adult)
            ->get(route('admin.reports.index'))
            ->assertRedirect(route('adult.dashboard'));
    }
}
