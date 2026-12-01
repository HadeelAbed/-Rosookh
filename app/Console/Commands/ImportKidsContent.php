<?php

namespace App\Console\Commands;

use App\Models\Ayah;
use App\Models\AyahTafsir;
use App\Models\Surah;
use App\Models\SurahStory;
use Illuminate\Console\Command;

/**
 * يستورد محتوى الأطفال: حكايات السور + تفسير مبسّط لكل آية.
 *
 * البيانات محفوظة في database/data حتى تُراجع وتُعدّل بسهولة.
 *   php artisan quran:import-kids-content --force
 *   php artisan quran:import-kids-content --stories
 *   php artisan quran:import-kids-content --tafsirs
 */
class ImportKidsContent extends Command
{
    protected $signature = 'quran:import-kids-content
        {--stories : حكايات السور فقط}
        {--tafsirs : تفسير الأطفال فقط}
        {--force : إعادة كتابة المحتوى الموجود}';

    protected $description = 'استيراد حكايات السور وتفسير الأطفال المبسّط من ملفات JSON';

    public function handle(): int
    {
        $onlyStories = (bool) $this->option('stories');
        $onlyTafsirs = (bool) $this->option('tafsirs');
        $both = ! $onlyStories && ! $onlyTafsirs;

        $exitCode = self::SUCCESS;

        if ($both || $onlyStories) {
            $exitCode = max($exitCode, $this->importStories());
        }

        if ($both || $onlyTafsirs) {
            $exitCode = max($exitCode, $this->importTafsirs());
        }

        return $exitCode;
    }

    private function importStories(): int
    {
        $path = database_path('data/surah-stories.json');
        $data = $this->readJson($path);

        if ($data === null) {
            return self::FAILURE;
        }

        $force = (bool) $this->option('force');
        $saved = 0;
        $skipped = 0;
        $missing = [];

        foreach ($data as $number => $story) {
            $surah = Surah::where('number', (int) $number)->first();

            if (! $surah) {
                $missing[] = $number;

                continue;
            }

            $existing = SurahStory::where('surah_id', $surah->id)->first();

            if ($existing && ! $force) {
                $skipped++;

                continue;
            }

            SurahStory::updateOrCreate(
                ['surah_id' => $surah->id],
                [
                    'tagline' => $story['tagline'] ?? null,
                    'story' => $story['story'],
                    'lessons' => $story['lessons'] ?? [],
                    'keywords' => $story['keywords'] ?? [],
                    'source' => $story['source'] ?? null,
                    // لا نمسح صورة مرفوعة يدوياً عند إعادة الاستيراد
                    'image_path' => $existing?->image_path,
                    'images' => $story['images'] ?? $existing?->images,
                ]
            );

            $saved++;
        }

        $this->info("حكايات السور: حُفظت {$saved}، تُخطّيت {$skipped}.");

        if ($missing) {
            $this->warn('سور غير موجودة في قاعدة البيانات: '.implode(', ', $missing));
        }

        return self::SUCCESS;
    }

    private function importTafsirs(): int
    {
        $path = database_path('data/kids-tafsirs.json');
        $data = $this->readJson($path);

        if ($data === null) {
            return self::FAILURE;
        }

        $force = (bool) $this->option('force');
        $saved = 0;
        $skipped = 0;
        $missing = [];

        foreach ($data as $key => $text) {
            [$surahNumber, $ayahNumber] = array_pad(explode(':', $key), 2, null);

            $surah = Surah::where('number', (int) $surahNumber)->first();

            if (! $surah || $ayahNumber === null) {
                $missing[] = $key;

                continue;
            }

            $ayah = Ayah::where('surah_id', $surah->id)
                ->where('number_in_surah', (int) $ayahNumber)
                ->first();

            if (! $ayah) {
                $missing[] = $key;

                continue;
            }

            $existing = AyahTafsir::where('ayah_id', $ayah->id)
                ->where('audience', AyahTafsir::AUDIENCE_KIDS)
                ->first();

            if ($existing && ! $force) {
                $skipped++;

                continue;
            }

            AyahTafsir::updateOrCreate(
                ['ayah_id' => $ayah->id, 'audience' => AyahTafsir::AUDIENCE_KIDS],
                [
                    'text' => $text,
                    'image_path' => $existing?->image_path,
                    'source' => 'تفسير مبسّط للأطفال — رُسوخ',
                ]
            );

            $saved++;
        }

        $this->info("تفسير الأطفال: حُفظ {$saved}، تُخطّي {$skipped}.");

        if ($missing) {
            $this->warn('آيات غير موجودة: '.implode(', ', $missing));
        }

        return self::SUCCESS;
    }

    private function readJson(string $path): ?array
    {
        if (! is_file($path)) {
            $this->error("الملف غير موجود: {$path}");

            return null;
        }

        $data = json_decode((string) file_get_contents($path), true);

        if (! is_array($data)) {
            $this->error("ملف JSON غير صالح: {$path}");

            return null;
        }

        return $data;
    }
}
