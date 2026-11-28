<?php

namespace Tests\Feature;

use App\Models\ChildProfile;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WelcomeTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_see_welcome_page(): void
    {
        $this->get('/')->assertOk()->assertSee('رُسوخ');
    }

    public function test_signed_in_users_are_sent_to_their_dashboard_from_guest_pages(): void
    {
        $this->seed(RolePermissionSeeder::class);

        foreach (['adult', 'parent', 'admin'] as $type) {
            $user = User::factory()->create(['type' => $type]);
            $user->assignRole($type);

            $this->actingAs($user)
                ->get('/register')
                ->assertRedirect(route("{$type}.dashboard"));

            $this->actingAs($user)
                ->get('/login')
                ->assertRedirect(route("{$type}.dashboard"));
        }
    }

    public function test_signed_in_users_see_their_dashboard_link(): void
    {
        $this->seed(RolePermissionSeeder::class);

        foreach (['adult', 'parent', 'admin', 'child'] as $type) {
            $user = User::factory()->create(['type' => $type]);
            $user->assignRole($type);

            if ($type === 'child') {
                ChildProfile::factory()->create(['user_id' => $user->id]);
            }

            $this->actingAs($user)
                ->get('/')
                ->assertOk()
                ->assertSee(route($type === 'adult' ? 'adult.dashboard' : "{$type}.dashboard"));
        }
    }
}
