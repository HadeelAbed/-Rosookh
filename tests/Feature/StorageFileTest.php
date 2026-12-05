<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class StorageFileTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
    }

    /** @test */
    public function it_serves_a_file_from_the_public_disk_without_a_symlink(): void
    {
        Storage::disk('public')->put('tafsirs/kids/1.jpg', 'image-bytes');

        $this->get('/storage/tafsirs/kids/1.jpg')
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff');
    }

    /** @test */
    public function it_returns_not_found_for_a_missing_file(): void
    {
        $this->get('/storage/tafsirs/kids/missing.jpg')->assertNotFound();
    }

    /** @test */
    public function it_refuses_executable_and_unknown_extensions(): void
    {
        Storage::disk('public')->put('scripts/shell.php', '<?php echo 1;');
        Storage::disk('public')->put('images/logo.svg', '<svg/>');

        $this->get('/storage/scripts/shell.php')->assertNotFound();
        $this->get('/storage/images/logo.svg')->assertNotFound();
    }

    /** @test */
    public function it_does_not_escape_the_storage_directory(): void
    {
        $this->get('/storage/../.env')->assertNotFound();
        $this->get('/storage/..%2F.env')->assertNotFound();
    }
}
