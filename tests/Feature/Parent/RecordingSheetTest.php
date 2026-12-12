<?php

namespace Tests\Feature\Parent;

use App\Models\Surah;
use App\Models\SurahStory;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\SurahSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class RecordingSheetTest extends TestCase
{
    use RefreshDatabase;

    private function parent(): User
    {
        $this->seed(RolePermissionSeeder::class);

        $parent = User::factory()->create(['type' => 'parent', 'email_verified_at' => now()]);
        $parent->assignRole('parent');

        return $parent;
    }

    /** @test */
    public function a_parent_sees_the_recording_sheet_with_scene_texts_and_filenames(): void
    {
        $this->seed(SurahSeeder::class);

        $surah = Surah::where('number', 105)->firstOrFail();

        SurahStory::create([
            'surah_id' => $surah->id,
            'tagline' => 'كيف حمى الله بيته من جيش الفيل؟',
            'story' => "جاء أبرهة بجيش عظيم فيه فيل ضخم ليهدم الكعبة.\nثم أرسل الله طيوراً تحمل حجارة من طين.",
            'lessons' => ['الله يحمي ما يشاء'],
            'keywords' => [['word' => 'أبابيل', 'meaning' => 'جماعات متتابعة']],
        ]);

        $this->actingAs($this->parent())
            ->get(route('parent.recording-sheet'))
            ->assertOk()
            ->assertSee('جاء أبرهة بجيش عظيم')
            ->assertSee('105-1')
            ->assertSee('105-2')
            ->assertSee('ورقة التسجيل');
    }

    /** @test */
    public function a_child_cannot_open_the_recording_sheet(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $child = User::factory()->create(['type' => 'child', 'email_verified_at' => now()]);
        $child->assignRole('child');

        $this->actingAs($child)
            ->get(route('parent.recording-sheet'))
            ->assertRedirect(route('child.dashboard'));
    }

    /** @test */
    public function guests_are_sent_to_login(): void
    {
        $this->get(route('parent.recording-sheet'))->assertRedirect(route('login'));
    }

    /** @test */
    public function an_admin_can_upload_a_scene_recording_from_the_sheet(): void
    {
        $this->seed(SurahSeeder::class);

        // مسار عام مؤقت: الرفع يحذف نسخ المشهد كلها، فلا نلمس أصولاً حقيقية
        $tmp = sys_get_temp_dir().'/rosookh-test-'.uniqid();
        File::ensureDirectoryExists($tmp.'/audio/stories');
        $this->app->usePublicPath($tmp);

        $surah = Surah::where('number', 111)->firstOrFail();

        SurahStory::create([
            'surah_id' => $surah->id,
            'tagline' => 'كيف حمى الله بيته من جيش الفيل؟',
            'story' => "جاء أبرهة بجيش عظيم فيه فيل ضخم ليهدم الكعبة.\nثم أرسل الله طيوراً تحمل حجارة من طين.",
        ]);

        $target = public_path('audio/stories/111-2.wav');
        File::ensureDirectoryExists(dirname($target));

        try {
            $this->seed(RolePermissionSeeder::class);

            // حساب إداري بمصادقة ثنائية بالبريد، وإلا يُوجّه إلى صفحة الأمان
            $admin = User::factory()->create([
                'type' => 'admin',
                'email_verified_at' => now(),
                'two_factor_method' => 'email',
            ]);
            $admin->assignRole('admin');

            $this->actingAs($admin)
                ->post(route('admin.recording-sheet.upload', ['surah' => 111, 'scene' => 2]), [
                    'audio' => UploadedFile::fake()->create('111-2.wav', 200, 'audio/wav'),
                ])
                ->assertRedirect()
                ->assertSessionHas('success');

            $this->assertFileExists($target);
        } finally {
            File::deleteDirectory($tmp);
        }
    }

    /** @test */
    public function a_child_cannot_upload_a_scene_recording(): void
    {
        $this->seed([RolePermissionSeeder::class, SurahSeeder::class]);

        $child = User::factory()->create(['type' => 'child', 'email_verified_at' => now()]);
        $child->assignRole('child');

        $this->actingAs($child)
            ->post(route('admin.recording-sheet.upload', ['surah' => 105, 'scene' => 1]), [
                'audio' => UploadedFile::fake()->create('x.wav', 100, 'audio/wav'),
            ])
            ->assertForbidden();
    }

    /** @test */
    public function a_parent_cannot_upload_a_scene_recording(): void
    {
        $this->seed([RolePermissionSeeder::class, SurahSeeder::class]);

        // الرفع انتقل إلى الإدارة، فلا يغيّر ولي أمر صوتاً يسمعه كل الأطفال
        $this->actingAs($this->parent())
            ->post(route('admin.recording-sheet.upload', ['surah' => 105, 'scene' => 1]), [
                'audio' => UploadedFile::fake()->create('x.wav', 100, 'audio/wav'),
            ])
            ->assertForbidden();
    }
}
