<?php

namespace Database\Seeders;

use App\Models\Ayah;
use App\Models\Surah;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class AyahSeeder extends Seeder
{
    protected string $apiBase = 'https://api.quran.com/api/v4';

    protected int $perPage = 500;

    public function run(): void
    {
        $this->command->info('بدء استيراد الآيات من Quran.com API...');

        $surahs = Surah::orderBy('number')->get();
        $totalAyahs = 0;
        $failedSurahs = [];
        $ayahOffset = 0; // أول رقم آية عالمي لهذه السورة

        foreach ($surahs as $surah) {
            try {
                $count = $this->importSurahAyahs($surah, $ayahOffset);
                $ayahOffset += $surah->ayah_count;
                $totalAyahs += $count;
                $this->command->info("  ✓ سورة {$surah->name_ar} ({$surah->number}): {$count} آية");
            } catch (\Exception $e) {
                $failedSurahs[] = [$surah->number, $surah->name_ar, $e->getMessage()];
                $this->command->error("  ✗ سورة {$surah->name_ar}: {$e->getMessage()}");
            }
        }

        $this->command->newLine();
        $this->command->info("تم الاستيراد: {$totalAyahs} آية من {$surahs->count()} سورة");

        if (! empty($failedSurahs)) {
            $this->command->warn('سور فاشلة:');
            foreach ($failedSurahs as $f) {
                $this->command->warn("  - سورة {$f[1]} (#{$f[0]}): {$f[2]}");
            }
        }
    }

    protected function importSurahAyahs(Surah $surah, int $ayahOffset): int
    {
        $cacheKey = "quran_ayahs_surah_{$surah->number}";

        $data = Cache::remember($cacheKey, 86400, function () use ($surah) {
            $response = Http::timeout(30)->get("{$this->apiBase}/verses/by_chapter/{$surah->number}", [
                'language' => 'ar',
                'words' => 'false',
                'fields' => 'text_uthmani,text_imlaei,page_number,juz_number,hizb_number,rub_el_hizb_number,sajdah,sajdah_type,ruku_number,manzil_number',
                'per_page' => $this->perPage,
            ]);

            if (! $response->successful()) {
                throw new \Exception("API Error: {$response->status()} - {$response->body()}");
            }

            return $response->json();
        });

        $verses = $data['verses'] ?? [];
        $count = 0;

        foreach ($verses as $verse) {
            $ayahNumber = $verse['verse_number'];

            Ayah::updateOrCreate(
                [
                    'surah_id' => $surah->id,
                    'number_in_surah' => $ayahNumber,
                ],
                [
                    'number_in_quran' => $ayahOffset + $ayahNumber, // ترقيم عالمي ثابت لكل المصحف
                    'text_uthmani' => $verse['text_uthmani'] ?? '',
                    'text_simple' => $verse['text_imlaei'] ?? $verse['text_uthmani'] ?? '',
                    'text_imlaei' => $verse['text_imlaei'] ?? null,
                    'page_number' => $verse['page_number'] ?? $surah->page_start,
                    'juz_number' => $verse['juz_number'] ?? 1,
                    'hizb_number' => $verse['hizb_number'] ?? 1,
                    'rub_el_hizb' => $verse['rub_el_hizb_number'] ?? 1,
                    'sajdah' => $verse['sajdah'] ?? false,
                    'sajdah_type' => $verse['sajdah_type'] ?? null,
                    'ruku_number' => $verse['ruku_number'] ?? null, // Will be cast to smallint
                    'manzil_number' => $verse['manzil_number'] ?? null,
                    'juz_start_ayah' => (bool) ($verse['juz_number'] ?? $surah->juz_start === 1 && $ayahNumber === 1),
                    'hizb_start_ayah' => (bool) ($verse['hizb_number'] ?? $surah->hizb_start === 1 && $ayahNumber === 1),
                    'page_start_ayah' => (bool) ($verse['page_number'] ?? $surah->page_start === $surah->page_start && $ayahNumber === 1),
                ]
            );
            $count++;
        }

        return $count;
    }
}
