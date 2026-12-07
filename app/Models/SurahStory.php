<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SurahStory extends Model
{
    protected $table = 'surah_stories';

    protected $fillable = [
        'surah_id',
        'tagline',
        'story',
        'lessons',
        'keywords',
        'image_path',
        'images',
        'source',
    ];

    protected function casts(): array
    {
        return [
            'lessons' => 'array',
            'keywords' => 'array',
            'images' => 'array',
        ];
    }

    public function surah(): BelongsTo
    {
        return $this->belongsTo(Surah::class);
    }

    /**
     * مشاهد الحكاية: كل سطر مشهد، ومعه ملف السرد الصوتي إن وُجد.
     *
     * @return array<int, array{text: string, audio: ?string, image: ?string}>
     */
    public function scenes(): array
    {
        $lines = array_values(array_filter(array_map(
            fn (string $line) => trim(preg_replace('/\s+/u', ' ', $line) ?? ''),
            preg_split('/\R+/u', (string) $this->story) ?: []
        )));

        $number = $this->surah?->number;
        $generated = self::generatedNarration();

        return array_map(function (string $line, int $index) use ($number, $generated) {
            $key = $number ? $number.'-'.($index + 1) : null;
            $base = $key ? 'audio/stories/'.$key : null;

            // wav/m4a قد تكون نبرة Gemini الآلية، وليست تسجيل ولي الأمر
            $isGenerated = $key !== null && in_array($key, $generated, true);

            $relative = null;
            $extension = null;
            $human = false;

            if ($base) {
                // الأولوية: تسجيل بشري (wav ثم m4a) ← ثم نبرة آلية (wav ثم m4a) ← mp3 القديمة
                $available = array_values(array_filter(
                    ['.wav', '.m4a', '.mp3'],
                    fn (string $candidate) => is_file(public_path($base.$candidate))
                ));

                // لو كان الملف بصيغة wav مولّداً آلياً، نبحث أولاً عن تسجيل بشري بصيغة m4a
                $humanOnly = $isGenerated
                    ? array_values(array_filter($available, fn (string $candidate) => $candidate === '.m4a'))
                    : $available;

                $chosen = null;

                foreach ($humanOnly as $candidate) {
                    $chosen = $candidate;
                    $human = in_array(ltrim($candidate, '.'), ['wav', 'm4a'], true);
                    break;
                }

                if ($chosen === null && $available) {
                    $chosen = $available[0];
                    $human = false;
                }

                if ($chosen !== null) {
                    $extension = ltrim($chosen, '.');
                    $relative = $base.$chosen;
                }
            }

            return [
                'text' => $line,
                'image' => $this->sceneImageUrl($index + 1),
                // بصمة زمنية حتى لا يشغّل المتصفح نسخة صوت قديمة مخزّنة بعد إعادة التوليد
                'audio' => $relative ? asset($relative).'?v='.(@filemtime(public_path($relative)) ?: 1) : null,
                'format' => $extension,
                'recorded' => $human,
                'automated' => $extension !== null && ! $human,
            ];
        }, $lines, array_keys($lines));
    }

    /**
     * تسجيل ولي الأمر يستبدل النبرة الآلية لنفس المشهد، فنزيله من السجل.
     */
    public static function markHumanNarration(int $surahNumber, int $sceneNumber): void
    {
        $path = storage_path('app/generated-narration.json');

        if (! is_file($path)) {
            return;
        }

        $keys = json_decode((string) file_get_contents($path), true);
        $keys = is_array($keys) ? $keys : [];
        $remaining = array_values(array_diff($keys, [$surahNumber.'-'.$sceneNumber]));

        if (count($remaining) !== count($keys)) {
            file_put_contents($path, json_encode($remaining, JSON_UNESCAPED_UNICODE));
        }
    }

    /**
     * أسماء الملفات المولّدة بالصوت الآلي (تُكتب من سكربت Gemini TTS).
     *
     * @return array<int, string>
     */
    protected static function generatedNarration(): array
    {
        static $cache = null;

        if ($cache !== null) {
            return $cache;
        }

        $path = storage_path('app/generated-narration.json');

        if (! is_file($path)) {
            return $cache = [];
        }

        $decoded = json_decode((string) file_get_contents($path), true);

        return $cache = is_array($decoded) ? array_values(array_filter($decoded, 'is_string')) : [];
    }

    /**
     * هل للحكاية سرد صوتي جاهز؟
     */
    public function hasNarration(): bool
    {
        foreach ($this->scenes() as $scene) {
            if ($scene['audio']) {
                return true;
            }
        }

        return false;
    }

    /**
     * رابط صورة القصة إن وُجدت (الغلاف، أو أول صورة مشهد).
     */
    public function imageUrl(): ?string
    {
        if ($this->image_path) {
            return $this->resolveImage($this->image_path);
        }

        // غلاف عام للسورة: images/surah-stories/{رقم السورة}.jpg
        $number = $this->surah?->number;

        foreach (['jpg', 'jpeg', 'webp', 'png'] as $extension) {
            $relative = 'images/surah-stories/'.$number.'.'.$extension;

            if ($number && is_file(public_path($relative))) {
                return $this->resolveImage($relative);
            }
        }

        return $this->sceneImageUrl(1);
    }

    /**
     * كل صور المشاهد مرتّبة حسب ترتيب المشهد.
     *
     * @return array<int, string>
     */
    public function sceneImages(): array
    {
        $images = is_array($this->images) ? $this->images : [];
        ksort($images, SORT_NUMERIC);

        $urls = array_filter(array_map(
            fn ($path) => is_string($path) && $path !== '' ? $this->resolveImage($path) : null,
            $images
        ));

        // صور ولّدناها على القرص ولم تُسجّل بعد في قاعدة البيانات
        $count = count(array_filter(preg_split('/\R+/u', (string) $this->story) ?: []));

        for ($scene = 1; $scene <= $count; $scene++) {
            if (isset($images[$scene]) || isset($images[(string) $scene])) {
                continue;
            }

            $path = $this->conventionImagePath($scene);
            if ($path) {
                $urls[] = $this->resolveImage($path);
            }
        }

        return array_values(array_unique($urls));
    }

    /**
     * صورة مشهد محدّد (رقم المشهد يبدأ من 1).
     */
    public function sceneImageUrl(int $sceneNumber): ?string
    {
        $images = is_array($this->images) ? $this->images : [];
        $path = $images[$sceneNumber] ?? $images[(string) $sceneNumber] ?? null;

        if (! is_string($path) || $path === '') {
            $path = $this->conventionImagePath($sceneNumber);
        }

        return is_string($path) && $path !== '' ? $this->resolveImage($path) : null;
    }

    /**
     * صورة مشهد بمسار متعارف عليه: images/surah-stories/{رقم السورة}-{رقم المشهد}.jpg
     * حتى تظهر الصور المولّدة على القرص قبل تحديث قاعدة البيانات.
     */
    private function conventionImagePath(int $sceneNumber): ?string
    {
        $number = $this->surah?->number;

        if (! $number) {
            return null;
        }

        foreach (['jpg', 'jpeg', 'webp', 'png'] as $extension) {
            $relative = 'images/surah-stories/'.$number.'-'.$sceneNumber.'.'.$extension;

            if (is_file(public_path($relative))) {
                return $relative;
            }
        }

        return null;
    }

    /**
     * هل للحكاية صور مشاهد؟
     */
    public function hasSceneImages(): bool
    {
        return $this->sceneImages() !== [];
    }

    private function resolveImage(string $path): string
    {
        if (str_starts_with($path, 'http')) {
            return $path;
        }

        $relative = ltrim($path, '/');
        $absolute = public_path($relative);

        // بصمة زمنية حتى لا يعرض المتصفح صورة قديمة بعد استبدالها
        $version = is_file($absolute) ? (@filemtime($absolute) ?: null) : null;

        return asset($relative).($version ? '?v='.$version : '');
    }
}
