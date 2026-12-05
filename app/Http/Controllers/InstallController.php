<?php

namespace App\Http\Controllers;

use Database\Seeders\AudioFileSeeder;
use Database\Seeders\AyahSeeder;
use Database\Seeders\RecitationSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\SurahSeeder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\View\View;
use Throwable;

/**
 * تركيب الموقع من المتصفح على استضافة بلا SSH.
 *
 * - لا يعمل إلا إذا ضُبط INSTALL_TOKEN (24 حرفاً على الأقل) في .env.
 * - يُقفل نهائياً بعد إنشاء storage/app/installed.lock.
 * - كل خطوة idempotent: يمكن إعادة المحاولة بأمان.
 */
class InstallController extends Controller
{
    public const STEPS = [
        'migrate' => 'إنشاء جداول قاعدة البيانات',
        'content' => 'الأدوار والسور والتلاوات',
        'ayahs' => 'استيراد الآيات من Quran.com',
        'audio' => 'روابط التلاوات الصوتية',
        'stories' => 'حكايات السور وتفسير الأطفال',
        'finish' => 'تجهيز التخزين والكاش',
    ];

    public function show(Request $request): View
    {
        $this->ensureEnabled();

        return view('install', [
            'steps' => self::STEPS,
            'token' => (string) $request->query('token', ''),
        ]);
    }

    public function run(Request $request): JsonResponse
    {
        $this->ensureEnabled();

        $token = (string) $request->input('token', '');

        if (! hash_equals((string) config('install.token'), $token)) {
            abort(403);
        }

        $step = (string) $request->input('step', '');

        if (! array_key_exists($step, self::STEPS)) {
            abort(422);
        }

        // الاستيراد قد يتجاوز دقيقة على الاستضافات البطيئة
        @set_time_limit(0);
        ignore_user_abort(true);

        try {
            $output = $this->runStep($step);
        } catch (Throwable $error) {
            report($error);

            return response()->json([
                'ok' => false,
                'step' => $step,
                'message' => 'فشلت هذه الخطوة. أعد المحاولة، وإن تكرر الخطأ راجع storage/logs/laravel.log.',
            ], 500);
        }

        return response()->json([
            'ok' => true,
            'step' => $step,
            'output' => $output,
            'done' => $step === 'finish',
        ]);
    }

    private function runStep(string $step): string
    {
        return match ($step) {
            'migrate' => $this->artisan('migrate', ['--force' => true]),
            'content' => $this->artisan('db:seed', ['--class' => RolePermissionSeeder::class, '--force' => true])
                .$this->artisan('db:seed', ['--class' => SurahSeeder::class, '--force' => true])
                .$this->artisan('db:seed', ['--class' => RecitationSeeder::class, '--force' => true]),
            'ayahs' => $this->artisan('db:seed', ['--class' => AyahSeeder::class, '--force' => true]),
            'audio' => $this->artisan('db:seed', ['--class' => AudioFileSeeder::class, '--force' => true]),
            'stories' => $this->artisan('quran:import-kids-content', ['--force' => true]),
            'finish' => $this->finish(),
        };
    }

    private function artisan(string $command, array $arguments = []): string
    {
        $code = Artisan::call($command, $arguments);
        $output = trim(Artisan::output());

        if ($code !== 0) {
            throw new \RuntimeException("Command [{$command}] exited with code {$code}: {$output}");
        }

        return $output;
    }

    private function finish(): string
    {
        // بعض الاستضافات المجانية تمنع symlink أو كتابة الكاش؛ لا نُفشل التركيب بسببها.
        $skipped = [];

        foreach (['storage:link', 'config:cache', 'view:cache', 'event:cache'] as $command) {
            try {
                $this->artisan($command);
            } catch (Throwable $error) {
                report($error);
                $skipped[] = $command;
            }
        }

        file_put_contents(storage_path('app/installed.lock'), now()->toDateTimeString());

        return $skipped === []
            ? 'اكتمل التركيب. احذف INSTALL_TOKEN من .env ثم احذف هذا الملف من السيرفر.'
            : 'اكتمل التركيب (تخطّينا: '.implode(', ', $skipped).'). احذف INSTALL_TOKEN من .env.';
    }

    private function ensureEnabled(): void
    {
        $token = (string) config('install.token');

        abort_if(strlen($token) < 24, 404);
        abort_if(is_file(storage_path('app/installed.lock')), 404);
    }
}
