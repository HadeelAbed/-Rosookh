<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Surah extends Model
{
    use HasFactory;

    protected $table = 'surahs';

    protected $fillable = [
        'number',
        'name_ar',
        'name_en',
        'name_transliteration',
        'revelation_type',    // meccan, medinan
        'ayah_count',
        'page_start',
        'page_end',
        'juz_start',
        'juz_end',
        'hizb_start',
        'hizb_end',
        'rub_el_hizb_start',
        'rub_el_hizb_end',
        'bismillah_pre',      // true/false (has bismillah before)
        'ruku_count',
    ];

    protected function casts(): array
    {
        return [
            'number' => 'integer',
            'ayah_count' => 'integer',
            'page_start' => 'integer',
            'page_end' => 'integer',
            'juz_start' => 'integer',
            'juz_end' => 'integer',
            'hizb_start' => 'integer',
            'hizb_end' => 'integer',
            'rub_el_hizb_start' => 'integer',
            'rub_el_hizb_end' => 'integer',
            'bismillah_pre' => 'boolean',
            'ruku_count' => 'integer',
        ];
    }

    // Relationships
    public function ayahs(): HasMany
    {
        return $this->hasMany(Ayah::class)->orderBy('number_in_surah');
    }

    public function audioFiles(): HasMany
    {
        return $this->hasMany(AudioFile::class);
    }

    /**
     * حكاية السورة المبسّطة للأطفال.
     */
    public function story(): HasOne
    {
        return $this->hasOne(SurahStory::class);
    }

    // Scopes
    public function scopeInJuz($query, $juzNumber)
    {
        return $query->where('juz_start', '<=', $juzNumber)
            ->where('juz_end', '>=', $juzNumber);
    }

    public function scopeInPage($query, $pageNumber)
    {
        return $query->where('page_start', '<=', $pageNumber)
            ->where('page_end', '>=', $pageNumber);
    }

    // Helpers
    public function getPagesCount(): int
    {
        return $this->page_end - $this->page_start + 1;
    }

    public function getJuzList(): array
    {
        return range($this->juz_start, $this->juz_end);
    }

    public function getDisplayName(): string
    {
        return $this->name_ar;
    }

    public function getRouteKeyName(): string
    {
        return 'number';
    }
}
