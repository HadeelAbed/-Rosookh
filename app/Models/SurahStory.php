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
