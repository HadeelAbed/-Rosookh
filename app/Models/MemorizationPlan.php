<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MemorizationPlan extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'name',
        'description',
        'type',               // surah, juz, page_range, custom
        'target_surah_id',    // nullable
        'target_juz',         // nullable
        'start_page',         // nullable
        'end_page',           // nullable
        'start_ayah_id',      // nullable
        'end_ayah_id',        // nullable
        'daily_target_ayahs',
        'weekly_target_sessions',
        'start_date',
        'target_end_date',    // estimated
        'actual_end_date',    // when completed
        'status',             // active, paused, completed, abandoned
        'settings',           // JSON: review_enabled, audio_enabled, etc.
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'target_end_date' => 'date',
            'actual_end_date' => 'date',
            'daily_target_ayahs' => 'integer',
            'weekly_target_sessions' => 'integer',
            'settings' => 'array',
        ];
    }

    // Relationships
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function targetSurah(): BelongsTo
    {
        return $this->belongsTo(Surah::class, 'target_surah_id');
    }

    public function startAyah(): BelongsTo
    {
        return $this->belongsTo(Ayah::class, 'start_ayah_id');
    }

    public function endAyah(): BelongsTo
    {
        return $this->belongsTo(Ayah::class, 'end_ayah_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(PlanItem::class, 'plan_id')->orderBy('order_index');
    }

    public function sessions(): HasMany
    {
        return $this->hasMany(Session::class);
    }

    // Scopes
    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    public function scopeCompleted($query)
    {
        return $query->where('status', 'completed');
    }

    // Helpers
    public function getProgressPercent(): float
    {
        $total = $this->items()->count();
        if ($total === 0) {
            return 0;
        }

        $completed = $this->items()->where('status', 'done')->count();

        return round(($completed / $total) * 100, 1);
    }

    public function getCompletedAyahsCount(): int
    {
        return $this->items()->where('status', 'done')->sum('ayahs_count');
    }

    public function getTotalAyahsCount(): int
    {
        return $this->items()->sum('ayahs_count');
    }

    public function getNextItem(): ?PlanItem
    {
        // المهام التي تحتاج إعادة تُعرض من جديد حتى لا تضيع من الخطة.
        return $this->items()
            ->whereIn('status', ['pending', 'in_progress', 'needs_review'])
            ->orderBy('order_index')
            ->first();
    }

    public function isCompleted(): bool
    {
        return $this->status === 'completed';
    }

    public function markCompleted(): void
    {
        $this->update([
            'status' => 'completed',
            'actual_end_date' => now()->toDateString(),
        ]);
    }
}
