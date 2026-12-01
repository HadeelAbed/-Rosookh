<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;

/**
 * ينزّل ملفات محرك التسميع Tilawa إلى public/tilawa/v2 لخدمتها من نفس الموقع،
 * بدل ما ينزّلها متصفح المستخدم من tilawa.dev (شبكات تحجبها أو تمنع الطلب).
 *
 *   php artisan tilawa:assets
 *   php artisan tilawa:assets --full
 */
class FetchTilawaAssets extends Command
{
    protected $signature = 'tilawa:assets
        {--full : نزّل نموذج الجودة الكامل (68MB) مع النسخة المصغّرة}
        {--force : أعد التنزيل حتى لو الملف موجود}';

    protected $description = 'تنزيل ملفات محرك التسميع Tilawa لاستضافتها محلياً';

    private const UPSTREAM = 'https://tilawa.dev/v2/';

    private const ORT_VERSION = '1.30.0';

    public function handle(): int
    {
        $files = [
            'reference/ref-v3.json',
            'runtime/ort/'.self::ORT_VERSION.'/ort-wasm-simd-threaded.jsep.mjs',
            'runtime/ort/'.self::ORT_VERSION.'/ort-wasm-simd-threaded.jsep.wasm',
        ];

        $tiers = $this->option('full')
            ? ['models/tilawa-v2-full-c16-l128-int8/1/model.onnx', 'models/tilawa-v2-full-c16-l128-int8/1/manifest.json']
            : [];

        $files = array_merge(
            ['models/tilawa-v2-lite-c16-l128-int8/1/model.onnx', 'models/tilawa-v2-lite-c16-l128-int8/1/manifest.json'],
            $files,
            $tiers
        );

        $failed = 0;

        foreach ($files as $relative) {
            $target = public_path('tilawa/v2/'.$relative);

            if (is_file($target) && ! $this->option('force')) {
                $this->line('موجود: '.$relative);

                continue;
            }

            File::ensureDirectoryExists(dirname($target));

            try {
                $response = Http::timeout(900)
                    ->withOptions(['sink' => $target])
                    ->get(self::UPSTREAM.$relative);
            } catch (\Throwable $error) {
                $this->error('فشل: '.$relative.' — '.$error->getMessage());
                $failed++;

                continue;
            }

            if (! $response->successful() || ! is_file($target) || filesize($target) === 0) {
                @unlink($target);
                $this->error('فشل: '.$relative.' — HTTP '.$response->status());
                $failed++;

                continue;
            }

            $this->info(sprintf('نُزّل: %s (%s MB)', $relative, number_format(filesize($target) / 1048576, 1)));
        }

        if ($failed > 0) {
            $this->warn("تعذّر نزول {$failed} ملفاً.");

            return self::FAILURE;
        }

        $this->info('ملفات المحرك جاهزة محلياً على /tilawa/v2/.');
        $this->line('لو عندك TILAWA_ASSET_BASE بالـ.env احذفه أو وجّهه إلى /tilawa/v2/.');

        return self::SUCCESS;
    }
}
