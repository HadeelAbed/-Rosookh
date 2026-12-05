<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\View\View;
use Throwable;

/**
 * تحديث الموقع من لوحة الإدارة على استضافة بلا SSH:
 * تشغيل الهجرات الجديدة وإعادة بناء الكاش بدون طرفية.
 */
class SystemController extends Controller
{
    public function index(): View
    {
        $migrator = app('migrator');
        $files = $migrator->getMigrationFiles(database_path('migrations'));
        $ran = $migrator->getRepository()->getRan();

        return view('admin.system.index', [
            'pending' => array_values(array_diff(array_keys($files), $ran)),
            'phpVersion' => PHP_VERSION,
            'laravelVersion' => app()->version(),
            'configCached' => is_file(base_path('bootstrap/cache/config.php')),
            'viewsCached' => count(glob(storage_path('framework/views/*.php')) ?: []) > 0,
            'installLocked' => is_file(storage_path('app/installed.lock')),
            'configWritable' => is_writable(base_path('bootstrap/cache')),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'action' => ['required', 'in:migrate,optimize,clear'],
        ], [], ['action' => 'الإجراء']);

        @set_time_limit(0);

        try {
            match ($data['action']) {
                'migrate' => $this->migrate(),
                'optimize' => $this->optimize(),
                'clear' => $this->clear(),
            };
        } catch (Throwable $error) {
            report($error);

            return back()->with('error', 'تعذّر تنفيذ العملية: '.mb_substr($error->getMessage(), 0, 160));
        }

        return back()->with('success', match ($data['action']) {
            'migrate' => 'تم تحديث قاعدة البيانات.',
            'optimize' => 'تم بناء الكاش.',
            'clear' => 'تم مسح الكاش.',
        });
    }

    private function migrate(): void
    {
        $code = Artisan::call('migrate', ['--force' => true]);

        if ($code !== 0) {
            throw new \RuntimeException(trim(Artisan::output()) ?: 'migrate failed');
        }
    }

    private function optimize(): void
    {
        foreach (['config:cache', 'view:cache', 'event:cache'] as $command) {
            Artisan::call($command);
        }
    }

    private function clear(): void
    {
        Artisan::call('optimize:clear');
    }
}
