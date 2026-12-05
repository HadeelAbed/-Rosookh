<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * فحص جاهزية الموقع قبل النشر: إعدادات الإنتاج، الصلاحيات، القاعدة، والهجرات.
 *
 *   php artisan rosookh:production-check
 *
 * يخرج برمز فشل إذا وُجد خطر حقيقي (بيانات مكشوفة، قاعدة غير متصلة، مجلد غير قابل للكتابة).
 */
class ProductionCheck extends Command
{
    protected $signature = 'rosookh:production-check';

    protected $description = 'فحص جاهزية الموقع للنشر: البيئة والصلاحيات وقاعدة البيانات';

    private int $failures = 0;

    private int $warnings = 0;

    /** @var array<int, array{0: string, 1: string, 2: string}> */
    private array $rows = [];

    public function handle(): int
    {
        $this->checkEnvironment();
        $this->checkDatabase();
        $this->checkWritability();
        $this->checkExposedFiles();
        $this->checkRuntime();

        $this->newLine();
        $this->table(['', 'الفحص', 'التفصيل'], $this->rows);
        $this->newLine();

        if ($this->failures > 0) {
            $this->error("غير جاهز للنشر: {$this->failures} مشكلة حرجة، {$this->warnings} تنبيه.");

            return self::FAILURE;
        }

        $this->info($this->warnings > 0
            ? "جاهز للنشر مع {$this->warnings} تنبيه."
            : 'جاهز للنشر — كل الفحوص ناجحة.');

        return self::SUCCESS;
    }

    private function checkEnvironment(): void
    {
        $this->pass('إصدار PHP', PHP_VERSION);

        $this->status(
            app()->environment() === 'production' ? 'ok' : 'fail',
            'APP_ENV',
            app()->environment().' (المطلوب production)'
        );

        $this->status(
            config('app.debug') ? 'fail' : 'ok',
            'APP_DEBUG',
            config('app.debug') ? 'مفعّل — يعرض تفاصيل الأخطاء للزوار' : 'معطّل'
        );

        $this->status(
            filled(config('app.key')) ? 'ok' : 'fail',
            'APP_KEY',
            filled(config('app.key')) ? 'مضبوط' : 'فارغ — نفّذ php artisan key:generate'
        );

        $url = (string) config('app.url');

        $this->status(
            str_starts_with($url, 'https://') && ! str_contains($url, 'CHANGE_ME') ? 'ok' : 'fail',
            'APP_URL',
            $url === '' ? 'فارغ' : $url
        );

        $this->status(
            config('session.secure') ? 'ok' : 'warn',
            'SESSION_SECURE_COOKIE',
            config('session.secure') ? 'الكوكيز على HTTPS فقط' : 'معطّل — فعّله بعد تركيب شهادة SSL'
        );

        $driver = (string) config('session.driver');

        $this->status(
            $driver === 'array' ? 'fail' : 'ok',
            'SESSION_DRIVER',
            $driver
        );

        $this->status(
            config('app.env') === 'production' && config('app.debug') === false ? 'ok' : 'warn',
            'الملفات المؤقتة',
            $this->isCached('config.php') ? 'الإعدادات مخزّنة (config:cache)' : 'غير مخزّنة — نفّذ php artisan config:cache'
        );
    }

    private function checkDatabase(): void
    {
        try {
            DB::select('select 1');
            $this->pass('قاعدة البيانات', config('database.default').' — اتصال ناجح');
        } catch (Throwable $error) {
            $this->markFail('قاعدة البيانات', 'تعذّر الاتصال: '.mb_substr($error->getMessage(), 0, 120));

            return;
        }

        try {
            /** @var array<string, string> $files */
            $files = app('migrator')->getMigrationFiles(database_path('migrations'));
            $ran = app('migrator')->getRepository()->getRan();
            $pending = array_values(array_diff(array_keys($files), $ran));

            $this->status(
                $pending === [] ? 'ok' : 'fail',
                'الهجرات',
                $pending === [] ? 'كل الهجرات منفّذة' : count($pending).' هجرة غير منفّذة — نفّذ php artisan migrate --force'
            );

            $sessionTable = (string) config('session.table', 'sessions');
            $sessions = config('session.driver') === 'database' && ! $this->hasTable($sessionTable);
            $this->status(
                $sessions ? 'fail' : 'ok',
                'جدول الجلسات',
                $sessions ? "مفقود مع SESSION_DRIVER=database ({$sessionTable})" : "{$sessionTable} موجود/غير مطلوب"
            );
        } catch (Throwable $error) {
            $this->markFail('الهجرات', 'تعذّر قراءة حالة الهجرات: '.mb_substr($error->getMessage(), 0, 120));
        }
    }

    private function checkWritability(): void
    {
        foreach ([
            'storage/framework/cache',
            'storage/framework/sessions',
            'storage/framework/views',
            'storage/logs',
            'bootstrap/cache',
            'public/audio/stories',
        ] as $relative) {
            $path = base_path($relative);

            if (! is_dir($path)) {
                $this->status('fail', 'مجلد '.$relative, 'غير موجود');

                continue;
            }

            $this->status(
                is_writable($path) ? 'ok' : 'fail',
                'مجلد '.$relative,
                is_writable($path) ? 'قابل للكتابة' : 'غير قابل للكتابة — اضبط الصلاحيات (755 للمجلدات)'
            );
        }

        $this->status(
            is_link(public_path('storage')) || is_dir(public_path('storage')) ? 'ok' : 'warn',
            'public/storage',
            is_link(public_path('storage')) ? 'رابط موجود' : 'غير موجود — نفّذ php artisan storage:link (مطلوب فقط لملفات storage)'
        );

        $this->status(
            is_writable(storage_path('app')) ? 'ok' : 'fail',
            'storage/app',
            is_writable(storage_path('app')) ? 'قابل للكتابة' : 'غير قابل للكتابة'
        );
    }

    private function checkExposedFiles(): void
    {
        foreach (['.env', 'admin-password.txt', 'var'] as $name) {
            $path = base_path($name);

            if (! file_exists($path)) {
                $this->pass('لا يوجد '.$name.' في الجذر', 'جيد');

                continue;
            }

            if ($name === '.env') {
                $permissions = @fileperms($path) & 0777;

                // على ويندوز لا معنى لصلاحيات الملف
                $this->status(
                    DIRECTORY_SEPARATOR === '\\' || $permissions === 0600 || $permissions === 0640 ? 'ok' : 'warn',
                    'صلاحيات .env',
                    DIRECTORY_SEPARATOR === '\\' ? 'لا تُفحص على ويندوز' : sprintf('%o — يُفضّل 600 أو 640', $permissions)
                );

                continue;
            }

            $this->status('warn', $name.' في جذر المشروع', 'احذفه قبل النشر — لا يجب أن يبقى على السيرفر');
        }

        $this->status(
            is_file(public_path('.htaccess')) ? 'ok' : 'fail',
            'public/.htaccess',
            is_file(public_path('.htaccess')) ? 'موجود' : 'مفقود — قد لا تعمل الروابط على Apache'
        );

        $this->checkAssets();

        $mailer = (string) config('mail.default');
        $smtp = (array) config('mail.mailers.smtp', []);

        if ($mailer === 'log' || blank($smtp['password'] ?? null)) {
            $this->status('warn', 'البريد', 'MAIL غير مضبوط — لن يصل تحقق التسجيل (استخدم Brevo)');
        }

        $installToken = (string) config('install.token');

        if ($installToken !== '') {
            $this->status(
                'warn',
                'INSTALL_TOKEN',
                is_file(storage_path('app/installed.lock'))
                    ? 'التركيب مكتمل — احذف المفتاح من .env'
                    : 'صفحة التركيب ما زالت مفتوحة — احذف المفتاح بعد اكتمال التركيب'
            );
        }
    }

    /**
     * ملفات Vite مبنية ومتتبَّعة في Git: نتحقق أن كل ما يطلبه manifest موجود فعلاً،
     * وإلا ظهر الموقع بلا تنسيق بعد النشر.
     */
    private function checkAssets(): void
    {
        $manifest = public_path('build/manifest.json');

        if (! is_file($manifest)) {
            $this->status('fail', 'public/build', 'مفقود — نفّذ npm run build وارفع public/build');

            return;
        }

        $entries = json_decode((string) file_get_contents($manifest), true);

        if (! is_array($entries)) {
            $this->status('fail', 'public/build/manifest.json', 'غير صالح');

            return;
        }

        $missing = [];

        foreach ($entries as $entry) {
            foreach (array_filter([$entry['file'] ?? null, ...($entry['css'] ?? [])]) as $asset) {
                if (! is_file(public_path('build/'.$asset))) {
                    $missing[] = $asset;
                }
            }
        }

        $this->status(
            $missing === [] ? 'ok' : 'fail',
            'أصول الواجهة (Vite)',
            $missing === []
                ? count($entries).' مدخل — كل الملفات موجودة'
                : 'ملفات ناقصة: '.implode('، ', array_slice($missing, 0, 3))
        );
    }

    private function checkRuntime(): void
    {
        $stories = glob(public_path('audio/stories/*')) ?: [];

        $this->pass('ملفات أصوات الحكايات', count($stories).' ملف — تأكد أنها منسوخة مع النشر');

        $missing = array_filter([
            'storage/app/google-tts-key.txt' => 'مفتاح Gemini (اختياري، لا ترفعه إلى Git)',
            'database/data/surah-stories.json' => 'حكايات السور',
            'database/data/kids-tafsirs.json' => 'تفسير الأطفال',
        ], fn (string $hint, string $file) => ! file_exists(base_path($file)), ARRAY_FILTER_USE_BOTH);

        $this->status(
            $missing === [] ? 'ok' : 'warn',
            'ملفات المحتوى',
            $missing === [] ? 'موجودة' : 'ناقصة: '.implode('، ', array_keys($missing))
        );

        $this->status(
            function_exists('opcache_get_status') ? 'ok' : 'warn',
            'OPcache',
            function_exists('opcache_get_status') ? 'متاح' : 'غير متاح — يُفضّل تفعيله للأداء'
        );
    }

    private function status(string $status, string $label, string $detail): void
    {
        $icon = match ($status) {
            'fail' => '<fg=red>✗ فشل</>',
            'warn' => '<fg=yellow>! تنبيه</>',
            default => '<fg=green>✓ نجح</>',
        };

        $this->rows[] = [$icon, $label, $detail];

        if ($status === 'fail') {
            $this->failures++;
        } elseif ($status === 'warn') {
            $this->warnings++;
        }
    }

    private function pass(string $label, string $detail): void
    {
        $this->status('ok', $label, $detail);
    }

    private function markFail(string $label, string $detail): void
    {
        $this->status('fail', $label, $detail);
    }

    private function isCached(string $file): bool
    {
        return is_file(base_path('bootstrap/cache/'.$file));
    }

    private function hasTable(string $table): bool
    {
        try {
            return DB::getSchemaBuilder()->hasTable($table);
        } catch (Throwable) {
            return false;
        }
    }
}
