<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InstallTest extends TestCase
{
    use RefreshDatabase;

    private string $token = 'install-token-for-tests-0123456789';

    private function lockPath(): string
    {
        return storage_path('app/installed.lock');
    }

    /** @test */
    public function the_installer_is_hidden_when_no_token_is_configured(): void
    {
        config(['install.token' => null]);

        $this->get('/install')->assertNotFound();
        $this->postJson('/install', ['step' => 'migrate', 'token' => ''])->assertNotFound();
    }

    /** @test */
    public function the_installer_page_opens_with_the_configured_token(): void
    {
        config(['install.token' => $this->token]);

        $this->get('/install?token='.$this->token)
            ->assertOk()
            ->assertSee('تركيب رُسوخ')
            ->assertSee('استيراد الآيات');
    }

    /** @test */
    public function a_wrong_token_is_rejected(): void
    {
        config(['install.token' => $this->token]);

        $this->postJson('/install', ['step' => 'migrate', 'token' => 'wrong-token'])
            ->assertForbidden();
    }

    /** @test */
    public function an_unknown_step_is_rejected(): void
    {
        config(['install.token' => $this->token]);

        $this->postJson('/install', ['step' => 'drop-everything', 'token' => $this->token])
            ->assertStatus(422);
    }

    /** @test */
    public function the_installer_closes_itself_after_finishing(): void
    {
        config(['install.token' => $this->token]);

        file_put_contents($this->lockPath(), 'installed');

        try {
            $this->get('/install?token='.$this->token)->assertNotFound();
            $this->postJson('/install', ['step' => 'migrate', 'token' => $this->token])->assertNotFound();
        } finally {
            @unlink($this->lockPath());
        }
    }
}
