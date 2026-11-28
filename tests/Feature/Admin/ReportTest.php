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
        $admin = $this->admin();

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
    public function period_filter_is_validated_and_applied(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->get(route('admin.reports.index', ['period' => 90]))
            ->assertOk()
            ->assertViewHas('period', 90);

        $this->actingAs($admin)
            ->get(route('admin.reports.index', ['period' => 5]))
            ->assertOk()
            ->assertViewHas('period', 30);
    }

    /** @test */
    public function reports_can_be_exported_as_csv(): void
    {
        $this->actingAs($this->admin())
            ->get(route('admin.reports.export', ['period' => 7]))
            ->assertOk()
            ->assertDownload();
    }

    /** @test */
    public function students_report_lists_students(): void
    {
        $admin = $this->admin();
        $child = User::factory()->create(['type' => 'child', 'name' => 'طفل تجريبي']);
        $child->assignRole('child');

        $this->actingAs($admin)
            ->get(route('admin.reports.students'))
            ->assertOk()
            ->assertSee('طفل تجريبي', false)
            ->assertViewHas('students', fn ($students) => $students->total() === 1);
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

    private function admin(): User
    {
        $admin = User::factory()->create(['type' => 'admin']);
        $admin->assignRole('admin');
        $admin->forceFill([
            'two_factor_secret' => 'JBSWY3DPEHPK3PXP',
            'two_factor_confirmed_at' => now(),
        ])->save();

        return $admin;
    }
}
