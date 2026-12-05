<?php

namespace Tests\Feature\Adult;

use App\Models\Surah;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\SurahSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * تقدّم التسميع محفوظ على الحساب لا في المتصفح: يُدمج الجزء الجديد فوق
 * المحفوظ، ولا يرى مستخدم محفوظ غيره.
 */
class TasmeeProgressTest extends TestCase
{
    use RefreshDatabase;

    private function adult(): User
    {
        $this->seed(RolePermissionSeeder::class);

        $adult = User::factory()->create(['type' => 'adult']);
        $adult->assignRole('adult');

        return $adult;
    }

    /** @test */
    public function guests_cannot_read_or_write_tasmee_progress(): void
    {
        $this->seed(SurahSeeder::class);
        $surah = Surah::firstOrFail();

        $this->get(route('api.tasmee.progress.show', $surah))->assertRedirect(route('login'));
        $this->post(route('api.tasmee.progress.store', $surah), ['payload' => []])
            ->assertRedirect(route('login'));
    }

    /** @test */
    public function saving_one_part_keeps_the_other_saved_parts(): void
    {
        $this->seed(SurahSeeder::class);
        $adult = $this->adult();
        $surah = Surah::firstOrFail();

        $this->actingAs($adult)
            ->postJson(route('api.tasmee.progress.store', $surah), [
                'payload' => [
                    'progress' => ['ayah' => 3, 'revealed' => ['0' => 2], 'at' => 111],
                    'listening' => ['ayah' => 1, 'at' => 111],
                ],
            ])
            ->assertOk();

        $this->actingAs($adult)
            ->postJson(route('api.tasmee.progress.store', $surah), [
                'payload' => ['recite' => ['revealed' => ['0' => 4], 'at' => 222]],
            ])
            ->assertOk();

        $payload = $this->actingAs($adult)
            ->getJson(route('api.tasmee.progress.show', $surah))
            ->assertOk()
            ->json('payload');

        $this->assertSame(3, $payload['progress']['ayah']);
        $this->assertSame(1, $payload['listening']['ayah']);
        $this->assertSame(222, $payload['recite']['at']);
    }

    /** @test */
    public function a_user_does_not_see_another_users_progress(): void
    {
        $this->seed(SurahSeeder::class);
        $surah = Surah::firstOrFail();

        $owner = $this->adult();
        $stranger = User::factory()->create(['type' => 'adult']);
        $stranger->assignRole('adult');

        $this->actingAs($owner)
            ->postJson(route('api.tasmee.progress.store', $surah), [
                'payload' => ['progress' => ['ayah' => 5, 'at' => 100]],
            ])
            ->assertOk();

        $payload = $this->actingAs($stranger)
            ->getJson(route('api.tasmee.progress.show', $surah))
            ->assertOk()
            ->json('payload');

        $this->assertSame([], $payload);
    }

    /** @test */
    public function an_oversized_payload_is_rejected_instead_of_stored(): void
    {
        $this->seed(SurahSeeder::class);
        $adult = $this->adult();
        $surah = Surah::firstOrFail();

        $this->actingAs($adult)
            ->postJson(route('api.tasmee.progress.store', $surah), [
                'payload' => ['progress' => ['blob' => str_repeat('ك', 70000)]],
            ])
            ->assertStatus(413);

        $this->assertDatabaseCount('tasmee_progress', 0);
    }
}
