<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AyahTafsir extends Model
{
    protected $table = 'ayah_tafsirs';

    public const AUDIENCE_ADULT = 'adult';

    public const AUDIENCE_KIDS = 'kids';

    protected $fillable = [
        'ayah_id',
        'audience',
        'text',
        'image_path',
        'source',
    ];

    public function ayah(): BelongsTo
    {
        return $this->belongsTo(Ayah::class);
    }

    public function isKids(): bool
    {
        return $this->audience === self::AUDIENCE_KIDS;
    }

    /**
     * رابط الصورة التوضيحية إن وُجدت (لتفسير الأطفال برسومات).
     */
    public function imageUrl(): ?string
    {
        if (! $this->image_path) {
            return null;
        }

        return str_starts_with($this->image_path, 'http')
            ? $this->image_path
            : asset('storage/'.ltrim($this->image_path, '/'));
    }
}
