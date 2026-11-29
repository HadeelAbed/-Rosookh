<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Ayah extends Model
{
    use HasFactory;

    protected $table = 'ayahs';

    protected $fillable = [
        'surah_id',
        'number_in_surah',
        'number_in_quran',
        'text_uthmani',       // نص بالرسم العثماني
        'text_simple',        // نص مبسط للعرض/البحث
        'text_imlaei',        // نص إملائي (اختياري)
        'page_number',
        'juz_number',
        'hizb_number',
        'rub_el_hizb',        // 1-8 (ربع الحزب)
        'sajdah',             // bool: آية سجود
        'sajdah_type',        // recommended, obligatory
        'ruku_number',        // رقم الركوع
        'manzil_number',      // رقم المنزل (1-7)
        'juz_start_ayah',     // bool: أول آية في الجزء
        'hizb_start_ayah',    // bool: أول آية في الحزب
        'page_start_ayah',    // bool: أول آية في الصفحة
    ];

    protected function casts(): array
    {
        return [
            'number_in_surah' => 'integer',
            'number_in_quran' => 'integer',
            'page_number' => 'integer',
            'juz_number' => 'integer',
            'hizb_number' => 'integer',
            'rub_el_hizb' => 'integer',
            'sajdah' => 'boolean',
            'ruku_number' => 'integer',
            'manzil_number' => 'integer',
            'juz_start_ayah' => 'boolean',
            'hizb_start_ayah' => 'boolean',
            'page_start_ayah' => 'boolean',
        ];
    }

    // Relationships
    public function surah(): BelongsTo
    {
        return $this->belongsTo(Surah::class);
    }

    public function audioFiles(): HasMany
    {
        return $this->hasMany(AudioFile::class);
    }

    public function tafsirs(): HasMany
    {
        return $this->hasMany(AyahTafsir::class);
    }

    /**
     * تفسير الآية حسب الجمهور: adult للبالغين، kids للأطفال.
     * إن لم يوجد تفسير للأطفال يُعاد تفسير البالغين مؤقتاً.
     */
    public function tafsirFor(string $audience = AyahTafsir::AUDIENCE_ADULT): ?AyahTafsir
    {
        $tafsirs = $this->relationLoaded('tafsirs')
            ? $this->tafsirs
            : $this->tafsirs()->get();

        return $tafsirs->firstWhere('audience', $audience)
            ?? ($audience === AyahTafsir::AUDIENCE_KIDS
                ? $tafsirs->firstWhere('audience', AyahTafsir::AUDIENCE_ADULT)
                : null);
    }

    public function sessionAyahs(): HasMany
    {
        return $this->hasMany(SessionAyah::class);
    }

    public function reviewQueue(): HasMany
    {
        return $this->hasMany(ReviewQueue::class);
    }

    // Scopes
    public function scopeInSurah($query, $surahNumber)
    {
        return $query->whereHas('surah', fn ($q) => $q->where('number', $surahNumber));
    }

    public function scopeInJuz($query, $juzNumber)
    {
        return $query->where('juz_number', $juzNumber);
    }

    public function scopeInPage($query, $pageNumber)
    {
        return $query->where('page_number', $pageNumber);
    }

    public function scopeInHizb($query, $hizbNumber)
    {
        return $query->where('hizb_number', $hizbNumber);
    }

    public function scopeSajdah($query)
    {
        return $query->where('sajdah', true);
    }

    public function scopeByQuranOrder($query)
    {
        return $query->orderBy('number_in_quran');
    }

    // Helpers
    public function getDisplayText(string $script = 'uthmani'): string
    {
        return match ($script) {
            'uthmani' => $this->text_uthmani,
            'simple' => $this->text_simple,
            'imlaei' => $this->text_imlaei ?? $this->text_simple,
            default => $this->text_uthmani,
        };
    }

    public function getAudioUrl(?string $reciter = null): ?string
    {
        $reciter = $reciter ?? config('quran.default.reciter');

        return $this->audioFiles()
            ->whereHas('recitation', fn ($q) => $q->where('slug', $reciter))
            ->first()?->file_path;
    }

    public function getLocationString(): string
    {
        return "سورة {$this->surah->name_ar} - آية {$this->number_in_surah} (صفحة {$this->page_number}, جزء {$this->juz_number})";
    }

    public function getRouteKeyName(): string
    {
        return 'number_in_quran';
    }
}
