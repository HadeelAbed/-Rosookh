<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SessionAyah extends Model
{
    use HasFactory;

    protected $fillable = [
        'session_id',
        'ayah_id',
        'status',             // memorized, needs_review, skipped
        'attempts',           // number of attempts
        'is_perfect',         // recited without mistakes
        'audio_path',         // local recording for this ayah
        'notes',              // specific notes for this ayah
        'review_due_at',      // when to review next
    ];

    protected function casts(): array
    {
        return [
            'attempts' => 'integer',
            'is_perfect' => 'boolean',
            'review_due_at' => 'datetime',
        ];
    }

    // Relationships
    public function session(): BelongsTo
    {
        return $this->belongsTo(Session::class);
    }

    public function ayah(): BelongsTo
    {
        return $this->belongsTo(Ayah::class);
    }

    // Helpers
    public function markPerfect(): void
    {
        $this->update([
            'status' => 'memorized',
            'is_perfect' => true,
        ]);
    }

    public function markNeedsReview(): void
    {
        $this->update(['status' => 'needs_review']);
    }

    public function scheduleReview(int $days): void
    {
        $this->update(['review_due_at' => now()->addDays($days)]);
    }
}
