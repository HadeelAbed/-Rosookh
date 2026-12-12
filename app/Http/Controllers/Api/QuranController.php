<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AudioFile;
use App\Models\Ayah;
use App\Models\Recitation;
use App\Models\Surah;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class QuranController extends Controller
{
    public function surahs(): JsonResponse
    {
        // قائمة السور ثابتة — تُخزَّن يوماً كاملاً بدل قراءة الجدول في كل طلب
        $surahs = Cache::remember('quran:surahs', now()->addDay(), function () {
            return Surah::orderBy('number')
                ->get(['id', 'number', 'name_ar', 'name_en', 'name_transliteration', 'ayah_count', 'page_start', 'page_end', 'juz_start', 'juz_end', 'revelation_type'])
                ->toArray();
        });

        return response()->json($surahs);
    }

    public function surah(Surah $surah): JsonResponse
    {
        $script = request('script', 'uthmani');
        $cacheKey = "quran:surah:{$surah->id}:{$script}";

        // نص السورة ومسارات الصوت لا تتغيّر — تخزين يوم يمنع N+1 على كل طلب
        $payload = Cache::remember($cacheKey, now()->addDay(), function () use ($surah, $script) {
            $ayahs = $surah->ayahs()
                ->with('audioFiles.recitation')
                ->orderBy('number_in_surah')
                ->get()
                ->map(function ($ayah) use ($script) {
                return [
                    'id' => $ayah->id,
                    'number_in_surah' => $ayah->number_in_surah,
                    'number_in_quran' => $ayah->number_in_quran,
                    'text' => $ayah->getDisplayText($script),
                    'page_number' => $ayah->page_number,
                    'juz_number' => $ayah->juz_number,
                    'hizb_number' => $ayah->hizb_number,
                    'rub_el_hizb' => $ayah->rub_el_hizb,
                    'sajdah' => $ayah->sajdah,
                    'sajdah_type' => $ayah->sajdah_type,
                    'audio' => $ayah->audioFiles->mapWithKeys(function ($audio) {
                        return [$audio->recitation->slug => [
                            'url' => $audio->file_path,
                            'duration_ms' => $audio->duration_ms,
                        ]];
                    }),
                ];
            })->all();

            return [
                'surah' => $surah->toArray(),
                'ayahs' => $ayahs,
            ];
        });

        return response()->json($payload)->header('Cache-Control', 'public, max-age=3600');
    }

    public function surahAudio(Surah $surah): JsonResponse
    {
        $audioFiles = AudioFile::where('surah_id', $surah->id)
            ->whereNull('ayah_id')
            ->with('recitation')
            ->get()
            ->groupBy('recitation.slug')
            ->map(function ($files) {
                return $files->map(function ($f) {
                    return [
                        'url' => $f->file_path,
                        'duration_ms' => $f->duration_ms,
                        'quality' => $f->quality,
                    ];
                });
            });

        return response()->json($audioFiles);
    }

    public function ayah(Ayah $ayah): JsonResponse
    {
        $script = request('script', 'uthmani');

        return response()->json([
            'id' => $ayah->id,
            'number_in_surah' => $ayah->number_in_surah,
            'number_in_quran' => $ayah->number_in_quran,
            'text' => $ayah->getDisplayText($script),
            'page_number' => $ayah->page_number,
            'juz_number' => $ayah->juz_number,
            'hizb_number' => $ayah->hizb_number,
            'rub_el_hizb' => $ayah->rub_el_hizb,
            'sajdah' => $ayah->sajdah,
            'sajdah_type' => $ayah->sajdah_type,
            'surah' => $ayah->surah->only(['id', 'number', 'name_ar', 'name_en']),
            'audio' => $ayah->audioFiles->mapWithKeys(function ($audio) {
                return [$audio->recitation->slug => [
                    'url' => $audio->file_path,
                    'duration_ms' => $audio->duration_ms,
                ]];
            }),
        ]);
    }

    public function audio(Ayah $ayah, $recitationSlug = null): JsonResponse
    {
        $recitation = $recitationSlug
            ? Recitation::where('slug', $recitationSlug)->first()
            : Recitation::where('is_default', true)->first();

        if (! $recitation) {
            return response()->json(['error' => 'Recitation not found'], 404);
        }

        $cacheKey = "quran:audio:{$ayah->id}:{$recitation->id}";

        $payload = Cache::remember($cacheKey, now()->addDay(), function () use ($ayah, $recitation) {
            $audioFile = $ayah->audioFiles()
                ->where('recitation_id', $recitation->id)
                ->first();

            if (! $audioFile) {
                return null;
            }

            return [
                'url' => $audioFile->file_path,
                'duration_ms' => $audioFile->duration_ms,
                'quality' => $audioFile->quality,
                'recitation' => $recitation->only(['slug', 'name_ar', 'style']),
            ];
        });

        if (! $payload) {
            return response()->json(['error' => 'Audio file not found'], 404);
        }

        return response()->json($payload)->header('Cache-Control', 'public, max-age=3600');
    }

    public function juz($juzNumber): JsonResponse
    {
        $ayahs = Ayah::where('juz_number', $juzNumber)
            ->with('surah:id,number,name_ar')
            ->orderBy('number_in_quran')
            ->get()
            ->map(function ($ayah) {
                return [
                    'id' => $ayah->id,
                    'number_in_surah' => $ayah->number_in_surah,
                    'number_in_quran' => $ayah->number_in_quran,
                    'text_uthmani' => $ayah->text_uthmani,
                    'text_simple' => $ayah->text_simple,
                    'page_number' => $ayah->page_number,
                    'surah' => $ayah->surah->only(['id', 'number', 'name_ar']),
                ];
            });

        return response()->json($ayahs);
    }

    public function page($pageNumber): JsonResponse
    {
        $ayahs = Ayah::where('page_number', $pageNumber)
            ->with('surah:id,number,name_ar')
            ->orderBy('number_in_quran')
            ->get()
            ->map(function ($ayah) {
                return [
                    'id' => $ayah->id,
                    'number_in_surah' => $ayah->number_in_surah,
                    'number_in_quran' => $ayah->number_in_quran,
                    'text_uthmani' => $ayah->text_uthmani,
                    'text_simple' => $ayah->text_simple,
                    'surah' => $ayah->surah->only(['id', 'number', 'name_ar']),
                    'is_page_start' => $ayah->page_start_ayah,
                ];
            });

        return response()->json($ayahs);
    }

    public function recitations(): JsonResponse
    {
        $recitations = Recitation::active()->orderBy('sort_order')->get();

        return response()->json($recitations);
    }

    public function search(Request $request): JsonResponse
    {
        $query = $request->get('q');
        $limit = max(1, min((int) $request->get('limit', 20), 50));

        if (! $query || strlen($query) < 2) {
            return response()->json([]);
        }

        $ayahs = Ayah::where('text_simple', 'like', "%{$query}%")
            ->orWhere('text_uthmani', 'like', "%{$query}%")
            ->with('surah:id,number,name_ar')
            ->limit($limit)
            ->get()
            ->map(function ($ayah) {
                return [
                    'id' => $ayah->id,
                    'surah' => $ayah->surah->name_ar,
                    'surah_number' => $ayah->surah->number,
                    'number_in_surah' => $ayah->number_in_surah,
                    'text' => $ayah->text_uthmani,
                    'page' => $ayah->page_number,
                ];
            });

        return response()->json($ayahs);
    }

    public function random(): JsonResponse
    {
        $ayah = Ayah::inRandomOrder()->with('surah')->first();

        if (! $ayah) {
            return response()->json(['error' => 'No ayahs found'], 404);
        }

        return response()->json([
            'id' => $ayah->id,
            'surah' => $ayah->surah->name_ar,
            'surah_number' => $ayah->surah->number,
            'number_in_surah' => $ayah->number_in_surah,
            'text_uthmani' => $ayah->text_uthmani,
            'text_simple' => $ayah->text_simple,
            'page' => $ayah->page_number,
            'juz' => $ayah->juz_number,
        ]);
    }
}
