<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReviewQueue extends Model
{
    use HasFactory;

    protected $table = 'review_queue';

    protected $fillable = [
        'user_id',
        'ayah_id',
        'source_session_id',   // Session that created this review item
        'source_plan_item_id', // PlanItem that created this review item
        'due_date',
        'interval_days',       // Current interval (1, 3, 7, 15, 30, 60...)
        'ease_factor',         // SM-2 ease factor (default 2.5)
        'repetitions',         // Number of successful reviews
        'last_reviewed_at',
        'last_rating',         // 0-5 (SM-2) or simple: easy/good/hard/again
        'status',              // due, overdue, completed, suspended
    ];

    protected function casts(): array
    {
        return [
            'due_date' => 'date',
            'interval_days' => 'integer',
            'ease_factor' => 'decimal:1',
            'repetitions' => 'integer',
            'last_reviewed_at' => 'datetime',
            'last_rating' => 'integer',
        ];
    }

    // Relationships
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function ayah(): BelongsTo
    {
        return $this->belongsTo(Ayah::class);
    }

    public function sourceSession(): BelongsTo
    {
        return $this->belongsTo(Session::class, 'source_session_id');
    }

    public function sourcePlanItem(): BelongsTo
    {
        return $this->belongsTo(PlanItem::class, 'source_plan_item_id');
    }

    // Scopes
    // نطاق على العمود مباشرة: يستخدم فهرس due_date، ويشمل مراجعات اليوم
    // حتى لو خُزّن معها وقت في بعض قواعد البيانات.
    public function scopeDue($query)
    {
        return $query->where('due_date', '<=', today()->endOfDay())
            ->where('status', 'due');
    }

    public function scopeOverdue($query)
    {
        return $query->where('due_date', '<', today()->startOfDay())
            ->where('status', 'due');
    }

    public function scopeDueToday($query)
    {
        return $query->whereBetween('due_date', [today()->startOfDay(), today()->endOfDay()])
            ->where('status', 'due');
    }

    // Helpers
    public function isOverdue(): bool
    {
        return $this->status === 'due' && $this->due_date->lt(today());
    }

    public function markReviewed(int $rating): void
    {
        // Simple algorithm for MVP, SM-2 for Phase 2
        $intervals = [1, 3, 7, 15, 30, 60, 120];
        $currentIndex = array_search($this->interval_days, $intervals);

        if ($currentIndex === false) {
            $currentIndex = 0;
        }

        $lastIndex = count($intervals) - 1;

        if ($rating >= 5) { // سهلة: قفزة خطوتين (1 ← 7 ← 15 ← 30)
            $nextIndex = min($currentIndex + 2, $lastIndex);
        } elseif ($rating === 4) { // جيدة: خطوة واحدة (1 ← 3 ← 7 ← 15)
            $nextIndex = min($currentIndex + 1, $lastIndex);
        } else { // صعبة أو أعدها: ترجع لأقصر فاصل، لأنها لسا ما تثبتت
            $nextIndex = 0;
        }

        $nextInterval = $intervals[$nextIndex];

        $this->update([
            'interval_days' => $nextInterval,
            'repetitions' => $this->repetitions + 1,
            'last_reviewed_at' => now(),
            'last_rating' => $rating,
            // "أعدها": تبقى مستحقة اليوم لتُعاد في نفس الجلسة
            'due_date' => $rating < 3
                ? now()->toDateString()
                : now()->addDays($nextInterval)->toDateString(),
            'status' => 'due',
        ]);
    }

    public function suspend(): void
    {
        $this->update(['status' => 'suspended']);
    }
}
