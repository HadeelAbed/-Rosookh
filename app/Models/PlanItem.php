<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PlanItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'plan_id',
        'surah_id',
        'ayah_start',
        'ayah_end',
        'ayahs_count',
        'target_date',
        'order_index',
        'status',             // pending, in_progress, done, needs_review
        'completed_at',
        'session_id',         // Link to session that completed this
    ];

    protected function casts(): array
    {
        return [
            'ayah_start' => 'integer',
            'ayah_end' => 'integer',
            'ayahs_count' => 'integer',
            'order_index' => 'integer',
            'target_date' => 'date',
            'completed_at' => 'datetime',
        ];
    }

    // Relationships
    public function plan(): BelongsTo
    {
        return $this->belongsTo(MemorizationPlan::class);
    }

    public function surah(): BelongsTo
    {
        return $this->belongsTo(Surah::class);
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(Session::class);
    }

    // Scopes
    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }

    public function scopeInProgress($query)
    {
        return $query->where('status', 'in_progress');
    }

    public function scopeDone($query)
    {
        return $query->where('status', 'done');
    }

    public function scopeNeedsReview($query)
    {
        return $query->where('status', 'needs_review');
    }

    public function scopeDueToday($query)
    {
        return $query->where('target_date', '<=', now()->toDateString())
            ->whereIn('status', ['pending', 'in_progress']);
    }

    // Helpers
    public function getAyahRange(): array
    {
        return [$this->ayah_start, $this->ayah_end];
    }

    public function markInProgress(): void
    {
        $this->update(['status' => 'in_progress']);
    }

    public function markDone(?int $sessionId = null): void
    {
        $this->update([
            'status' => 'done',
            'completed_at' => now(),
            'session_id' => $sessionId,
        ]);
    }

    public function markNeedsReview(): void
    {
        $this->update(['status' => 'needs_review']);
    }
}
