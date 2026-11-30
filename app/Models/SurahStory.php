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
        'source',
    ];

    protected function casts(): array
    {
        return [
            'lessons' => 'array',
            'keywords' => 'array',
        ];
    }

    public function surah(): BelongsTo
    {
        return $this->belongsTo(Surah::class);
    }

    /**
     * مشاهد الحكاية: كل سطر مشهد، ومعه ملف السرد الصوتي إن وُجد.
     *
     * @return array<int, array{text: string, audio: ?string}>
     */
    public function scenes(): array
    {
        $lines = array_values(array_filter(array_map(
            fn (string $line) => trim(preg_replace('/\s+/u', ' ', $line) ?? ''),
            preg_split('/\R+/u', (string) $this->story) ?: []
        )));

        $number = $this->surah?->number;

        return array_map(function (string $line, int $index) use ($number) {
            $base = $number ? 'audio/stories/'.$number.'-'.($index + 1) : null;

            // الأولوية لتسجيل بشري (wav/m4a) قبل الصوت الآلي (mp3)
            $relative = null;
            $extension = null;
            foreach (['.wav', '.m4a', '.mp3'] as $candidate) {
                if ($base && file_exists(public_path($base.$candidate))) {
                    $relative = $base.$candidate;
                    $extension = ltrim($candidate, '.');
                    break;
                }
            }

            return [
                'text' => $line,
                'audio' => $relative ? asset($relative) : null,
                'format' => $extension,
                'recorded' => in_array($extension, ['wav', 'm4a'], true),
            ];
        }, $lines, array_keys($lines));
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
     * رابط صورة القصة إن وُجدت.
     */
    public function imageUrl(): ?string
    {
        if (! $this->image_path) {
            return null;
        }

        return str_starts_with($this->image_path, 'http')
            ? $this->image_path
            : asset(ltrim($this->image_path, '/'));
    }
}
