<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use Database\Seeders\RecitationSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\SurahSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected User $regularUser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);

        $this->admin = User::factory()->create(['type' => 'admin']);
        $this->admin->assignRole('admin');
        // المصادقة الثنائية إلزامية للأدمن في لوحة الإدارة
        $this->admin->forceFill([
            'two_factor_secret' => 'JBSWY3DPEHPK3PXP',
            'two_factor_confirmed_at' => now(),
        ])->save();

        $this->regularUser = User::factory()->create(['type' => 'adult']);
        $this->regularUser->assignRole('adult');
    }

    /** @test */
    public function admin_can_access_users_index()
    {
        $response = $this->actingAs($this->admin)->get(route('admin.users.index'));

        $response->assertStatus(200);
        $response->assertViewIs('admin.users.index');
    }

    /** @test */
    public function admin_can_create_user()
    {
        $response = $this->actingAs($this->admin)->post(route('admin.users.store'), [
            'name' => 'مستخدم جديد',
            'email' => 'new@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'type' => 'adult',
            'is_active' => true,
        ]);

        $response->assertRedirect(route('admin.users.index'));
        $this->assertDatabaseHas('users', [
            'email' => 'new@example.com',
            'type' => 'adult',
        ]);
    }

    /** @test */
    public function admin_can_update_user()
    {
        $response = $this->actingAs($this->admin)->put(route('admin.users.update', $this->regularUser), [
            'name' => 'اسم محدث',
            'email' => $this->regularUser->email,
            'type' => 'parent',
            'is_active' => true,
        ]);

        $response->assertRedirect(route('admin.users.index'));
        $this->assertDatabaseHas('users', [
            'id' => $this->regularUser->id,
            'name' => 'اسم محدث',
            'type' => 'parent',
        ]);
    }

    /** @test */
    public function admin_can_delete_user()
    {
        $userToDelete = User::factory()->create(['type' => 'adult']);
        $userToDelete->assignRole('adult');

        $response = $this->actingAs($this->admin)->delete(route('admin.users.destroy', $userToDelete));

        $response->assertRedirect(route('admin.users.index'));
        $this->assertDatabaseMissing('users', ['id' => $userToDelete->id]);
    }

    /** @test */
    public function non_admin_cannot_access_admin_users()
    {
        $response = $this->actingAs($this->regularUser)->get(route('admin.users.index'));

        $response->assertRedirect(route('adult.dashboard'));
    }

    /** @test */
    public function admin_can_access_surahs_index()
    {
        $this->seed(SurahSeeder::class);

        $response = $this->actingAs($this->admin)->get(route('admin.surahs.index'));

        $response->assertStatus(200);
        $response->assertViewIs('admin.surahs.index');
    }

    /** @test */
    public function admin_can_access_recitations_index()
    {
        $this->seed(RecitationSeeder::class);

        $response = $this->actingAs($this->admin)->get(route('admin.recitations.index'));

        $response->assertStatus(200);
        $response->assertViewIs('admin.recitations.index');
    }
}
