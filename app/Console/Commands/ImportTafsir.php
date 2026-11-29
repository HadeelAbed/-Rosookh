<?php

namespace App\Console\Commands;

use App\Models\Ayah;
use App\Models\AyahTafsir;
use App\Models\Surah;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;

/**
 * يجلب «التفسير الميسر» لكل آية ويحفظه في جدول ayah_tafsirs.
 *
 * أمثلة:
 *   php artisan quran:import-tafsir --all
 *   php artisan quran:import-tafsir --surah=1 --surah=2
 *   php artisan quran:import-tafsir --all --force
 */
class ImportTafsir extends Command
{
    protected $signature = 'quran:import-tafsir
        {--surah=* : أرقام سور محددة (يمكن تكرار الخيار)}
        {--all : كل السور الموجودة في قاعدة البيانات}
        {--force : إعادة كتابة التفسير الموجود}';

    protected $description = 'استيراد تفسير الآيات (التفسير الميسر) وحفظه محلياً';

    private const SOURCE_NAME = 'التفسير الميسر';

    private const EDITION = 'ar.muyassar';

    public function handle(): int
    {
        $surahNumbers = $this->surahNumbers();

        if (empty($surahNumbers)) {
            $this->error('حدّد سوراً بـ --surah=1 أو استخدم --all.');

            return self::FAILURE;
        }

        $force = (bool) $this->option('force');
        $saved = 0;
        $skipped = 0;
        $failed = [];

        foreach ($surahNumbers as $number) {
            $surah = Surah::where('number', $number)->first();

            if (! $surah) {
                $this->warn("السورة {$number}: غير موجودة في قاعدة البيانات — تم تجاوزها");
                $failed[] = $number;

                continue;
            }

            $wanted = Ayah::where('surah_id', $surah->id)->count();

            if (! $force) {
                $existing = AyahTafsir::whereIn('ayah_id', Ayah::where('surah_id', $surah->id)->select('id'))
                    ->where('audience', AyahTafsir::AUDIENCE_ADULT)
                    ->count();

                if ($wanted > 0 && $existing >= $wanted) {
                    $this->line("السورة {$surah->name_ar}: التفسير موجود كاملاً — تم تجاوزه");
                    $skipped += $existing;

                    continue;
                }
            }

            $rows = $this->fetchTafsir($number);

            if ($rows === null) {
                $this->error("السورة {$surah->name_ar}: تعذّر جلب التفسير — تم تجاوزها");
                $failed[] = $number;

                continue;
            }

            $updated = 0;

            foreach ($rows as $row) {
                $ayahNumber = (int) ($row['numberInSurah'] ?? 0);
                $text = trim(strip_tags((string) ($row['text'] ?? '')));

                if ($ayahNumber < 1 || $text === '') {
                    continue;
                }

                $ayah = Ayah::where('surah_id', $surah->id)
                    ->where('number_in_surah', $ayahNumber)
                    ->first();

                if (! $ayah) {
                    continue;
                }

                AyahTafsir::updateOrCreate(
                    ['ayah_id' => $ayah->id, 'audience' => AyahTafsir::AUDIENCE_ADULT],
                    ['text' => $text, 'source' => self::SOURCE_NAME]
                );

                $updated++;
            }

            $saved += $updated;
            $this->info("السورة {$surah->name_ar}: {$updated} آية");

            usleep(200000); // لطف بالخادم بين الطلبات
        }

        $this->newLine();
        $this->info("تم حفظ {$saved} تفسيراً".($skipped ? " (وتُجوز {$skipped} موجوداً)" : '').'.');

        if ($failed) {
            $this->warn('سور لم تُستورد: '.implode('، ', array_unique($failed)));

            return self::FAILURE;
        }

        return self::SUCCESS;
    }

    /**
     * @return array<int, string>
     */
    private function surahNumbers(): array
    {
        if ($this->option('all')) {
            return Surah::whereHas('ayahs')->orderBy('number')->pluck('number')->all();
        }

        return array_values(array_filter(array_map(
            'intval',
            (array) $this->option('surah')
        )));
    }

    /**
     * @return array<int, array<string, mixed>>|null
     */
    private function fetchTafsir(int $surahNumber): ?array
    {
        try {
            $response = Http::timeout(20)
                ->retry(2, 500)
                ->get("https://api.alquran.cloud/v1/surah/{$surahNumber}/".self::EDITION);

            if (! $response->successful()) {
                return null;
            }

            return $response->json('data.ayahs') ?? null;
        } catch (\Throwable $e) {
            report($e);

            return null;
        }
    }
}
