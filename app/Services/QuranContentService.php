<?php

namespace App\Services;

use App\Models\AudioFile;
use App\Models\Ayah;
use App\Models\Recitation;
use App\Models\Surah;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class QuranContentService
{
    protected string $apiBaseUrl;

    protected int $cacheTtl;

    public function __construct()
    {
        $this->apiBaseUrl = config('quran.api.base_url', 'https://api.quran.com/api/v4');
        $this->cacheTtl = config('quran.api.cache_ttl', 86400);
    }

    /**
     * Import all surahs from Quran.com API
     */
    public function importSurahs(): int
    {
        $response = $this->getApi('/chapters?language=ar');
        $data = $response['chapters'] ?? [];

        $count = 0;
        foreach ($data as $chapter) {
            Surah::updateOrCreate(
                ['number' => $chapter['id']],
                [
                    'name_ar' => $chapter['name_arabic'],
                    'name_en' => $chapter['name_simple'],
                    'name_transliteration' => $chapter['transliterated_name'],
                    'revelation_type' => $chapter['revelation_type'],
                    'ayah_count' => $chapter['verses_count'],
                    'page_start' => $chapter['pages'][0] ?? 1,
                    'page_end' => $chapter['pages'][count($chapter['pages']) - 1] ?? 1,
                    'juz_start' => $this->getJuzForPage($chapter['pages'][0] ?? 1),
                    'juz_end' => $this->getJuzForPage($chapter['pages'][count($chapter['pages']) - 1] ?? 1),
                    'hizb_start' => 1, // Will be calculated properly
                    'hizb_end' => 1,
                    'rub_el_hizb_start' => 1,
                    'rub_el_hizb_end' => 1,
                    'bismillah_pre' => $chapter['id'] !== 1 && $chapter['id'] !== 9,
                    'ruku_count' => $chapter['ruku_count'] ?? 0,
                ]
            );
            $count++;
        }

        return $count;
    }

    /**
     * Import ayahs for a specific surah
     */
    public function importAyahsForSurah(int $surahNumber): int
    {
        $surah = Surah::where('number', $surahNumber)->first();
        if (! $surah) {
            return 0;
        }

        $response = $this->getApi("/verses/by_chapter/{$surahNumber}?words=true&fields=text_uthmani,text_imlaei,page_number,juz_number,hizb_number,rub_el_hizb_number,sajdah");
        $verses = $response['verses'] ?? [];

        $count = 0;
        foreach ($verses as $verse) {
            Ayah::updateOrCreate(
                ['surah_id' => $surah->id, 'number_in_surah' => $verse['verse_number']],
                [
                    'number_in_quran' => $verse['verse_key'], // Will be calculated
                    'text_uthmani' => $verse['text_uthmani'] ?? '',
                    'text_simple' => $verse['text_imlaei'] ?? $verse['text_uthmani'] ?? '',
                    'text_imlaei' => $verse['text_imlaei'] ?? null,
                    'page_number' => $verse['page_number'] ?? 1,
                    'juz_number' => $verse['juz_number'] ?? 1,
                    'hizb_number' => $verse['hizb_number'] ?? 1,
                    'rub_el_hizb' => $verse['rub_el_hizb_number'] ?? 1,
                    'sajdah' => $verse['sajdah'] ?? false,
                    'sajdah_type' => $verse['sajdah_type'] ?? null,
                ]
            );
            $count++;
        }

        return $count;
    }

    /**
     * Import all ayahs (heavy operation - run in chunks)
     */
    public function importAllAyahs(): int
    {
        $total = 0;
        for ($i = 1; $i <= 114; $i++) {
            $total += $this->importAyahsForSurah($i);
        }

        return $total;
    }

    /**
     * Get surah with ayahs for reading
     */
    public function getSurahForReading(int $surahNumber, string $script = 'uthmani'): ?array
    {
        $surah = Surah::where('number', $surahNumber)
            ->with(['ayahs' => fn ($q) => $q->orderBy('number_in_surah')])
            ->first();

        if (! $surah) {
            return null;
        }

        return [
            'surah' => $surah,
            'ayahs' => $surah->ayahs->map(function ($ayah) use ($script) {
                return [
                    'id' => $ayah->id,
                    'number' => $ayah->number_in_surah,
                    'number_in_quran' => $ayah->number_in_quran,
                    'text' => $ayah->getDisplayText($script),
                    'page' => $ayah->page_number,
                    'juz' => $ayah->juz_number,
                    'hizb' => $ayah->hizb_number,
                    'sajdah' => $ayah->sajdah,
                    'audio' => $ayah->audioFiles->map(fn ($af) => [
                        'recitation_id' => $af->recitation_id,
                        'url' => $af->file_path,
                        'duration' => $af->duration_ms,
                    ])->keyBy('recitation_id'),
                ];
            })->values(),
        ];
    }

    /**
     * Get ayahs by juz
     */
    public function getAyahsByJuz(int $juzNumber, string $script = 'uthmani'): Collection
    {
        return Ayah::where('juz_number', $juzNumber)
            ->with('surah')
            ->orderBy('number_in_quran')
            ->get()
            ->map(function ($ayah) use ($script) {
                return [
                    'id' => $ayah->id,
                    'surah' => $ayah->surah->name_ar,
                    'surah_number' => $ayah->surah->number,
                    'number_in_surah' => $ayah->number_in_surah,
                    'number_in_quran' => $ayah->number_in_quran,
                    'text' => $ayah->getDisplayText($script),
                    'page' => $ayah->page_number,
                ];
            });
    }

    /**
     * Get ayahs by page
     */
    public function getAyahsByPage(int $pageNumber, string $script = 'uthmani'): Collection
    {
        return Ayah::where('page_number', $pageNumber)
            ->with('surah')
            ->orderBy('number_in_quran')
            ->get()
            ->map(function ($ayah) use ($script) {
                return [
                    'id' => $ayah->id,
                    'surah' => $ayah->surah->name_ar,
                    'surah_number' => $ayah->surah->number,
                    'number_in_surah' => $ayah->number_in_surah,
                    'number_in_quran' => $ayah->number_in_quran,
                    'text' => $ayah->getDisplayText($script),
                    'is_page_start' => $ayah->page_start_ayah,
                ];
            });
    }

    /**
     * Get available recitations
     */
    public function getRecitations(): Collection
    {
        return Recitation::active()->orderBy('sort_order')->get();
    }

    /**
     * Get audio URL for ayah
     */
    public function getAudioUrl(int $ayahId, ?string $reciterSlug = null): ?string
    {
        $recitation = $reciterSlug
            ? Recitation::where('slug', $reciterSlug)->first()
            : Recitation::where('is_default', true)->first();

        if (! $recitation) {
            return null;
        }

        $audioFile = AudioFile::where('recitation_id', $recitation->id)
            ->where('ayah_id', $ayahId)
            ->first();

        return $audioFile?->file_path;
    }

    /**
     * Search ayahs by text
     */
    public function searchAyahs(string $query, int $limit = 20): Collection
    {
        return Ayah::where('text_simple', 'like', "%{$query}%")
            ->orWhere('text_uthmani', 'like', "%{$query}%")
            ->with('surah')
            ->limit($limit)
            ->get()
            ->map(fn ($ayah) => [
                'id' => $ayah->id,
                'surah' => $ayah->surah->name_ar,
                'surah_number' => $ayah->surah->number,
                'number_in_surah' => $ayah->number_in_surah,
                'text' => $ayah->text_uthmani,
                'page' => $ayah->page_number,
            ]);
    }

    /**
     * Get random ayah for daily inspiration
     */
    public function getRandomAyah(): ?array
    {
        $ayah = Ayah::inRandomOrder()->with('surah')->first();
        if (! $ayah) {
            return null;
        }

        return [
            'id' => $ayah->id,
            'surah' => $ayah->surah->name_ar,
            'surah_number' => $ayah->surah->number,
            'number_in_surah' => $ayah->number_in_surah,
            'text_uthmani' => $ayah->text_uthmani,
            'text_simple' => $ayah->text_simple,
            'page' => $ayah->page_number,
            'juz' => $ayah->juz_number,
        ];
    }

    /**
     * Get ayahs for memorization plan range
     */
    public function getAyahsForRange(int $surahId, int $startAyah, int $endAyah, string $script = 'uthmani'): Collection
    {
        return Ayah::where('surah_id', $surahId)
            ->whereBetween('number_in_surah', [$startAyah, $endAyah])
            ->orderBy('number_in_surah')
            ->get()
            ->map(function ($ayah) use ($script) {
                return [
                    'id' => $ayah->id,
                    'number' => $ayah->number_in_surah,
                    'text' => $ayah->getDisplayText($script),
                    'page' => $ayah->page_number,
                    'audio' => $ayah->audioFiles->keyBy('recitation_id'),
                ];
            });
    }

    /**
     * Make API request with caching
     */
    protected function getApi(string $endpoint): array
    {
        $cacheKey = 'quran_api_'.md5($endpoint);

        return Cache::remember($cacheKey, $this->cacheTtl, function () use ($endpoint) {
            $response = Http::timeout(config('quran.api.timeout', 10))
                ->get("{$this->apiBaseUrl}{$endpoint}");

            if (! $response->successful()) {
                throw new \Exception("Quran API error: {$response->status()}");
            }

            return $response->json();
        });
    }

    /**
     * Calculate juz from page (approximation)
     */
    protected function getJuzForPage(int $page): int
    {
        if ($page <= 0) {
            return 1;
        }
        if ($page >= 604) {
            return 30;
        }

        return min(30, max(1, (int) ceil($page / 20.13)));
    }
}
