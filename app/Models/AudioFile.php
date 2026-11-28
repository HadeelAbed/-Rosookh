<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AudioFile extends Model
{
    use HasFactory;

    protected $fillable = [
        'recitation_id',
        'surah_id',
        'ayah_id',            // nullable for page/surah level files
        'file_path',          // URL or local path
        'duration_ms',
        'file_size',          // bytes
        'format',             // mp3, ogg
        'quality',            // 128kbps, 256kbps
        'checksum',           // for verification
    ];

    protected $appends = ['url'];

    /**
     * رابط قابل للتشغيل مباشرة في المتصفح حتى لو كان المسار مخزّناً نسبياً.
     */
    public function getUrlAttribute(): string
    {
        $path = (string) $this->file_path;

        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://') || str_starts_with($path, '//')) {
            return $path;
        }

        return 'https://verses.quran.com/'.ltrim($path, '/');
    }

    protected function casts(): array
    {
        return [
            'duration_ms' => 'integer',
            'file_size' => 'integer',
        ];
    }

    public function recitation(): BelongsTo
    {
        return $this->belongsTo(Recitation::class);
    }

    public function surah(): BelongsTo
    {
        return $this->belongsTo(Surah::class);
    }

    public function ayah(): BelongsTo
    {
        return $this->belongsTo(Ayah::class);
    }

    public function getDurationFormatted(): string
    {
        $seconds = floor($this->duration_ms / 1000);
        $minutes = floor($seconds / 60);
        $remainingSeconds = $seconds % 60;

        return sprintf('%d:%02d', $minutes, $remainingSeconds);
    }
}
