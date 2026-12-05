<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SystemTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
    }

    /** @test */
    public function admin_can_open_the_system_page(): void
    {
        $this->actingAs($this->admin())
            ->get(route('admin.system.index'))
            ->assertOk()
            ->assertSee('النظام والتحديث')
            ->assertSee('تشغيل الهجرات');
    }

    /** @test */
    public function non_admin_cannot_open_the_system_page(): void
    {
        $parent = User::factory()->create(['type' => 'adult']);
        $parent->assignRole('adult');

        $this->actingAs($parent)
            ->get(route('admin.system.index'))
            ->assertRedirect(route('adult.dashboard'));
    }

    /** @test */
    public function unsupported_actions_are_rejected(): void
    {
        $this->actingAs($this->admin())
            ->post(route('admin.system.update'), ['action' => 'drop-all-tables'])
            ->assertSessionHasErrors('action');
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
