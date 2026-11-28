<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Session extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'plan_id',
        'type',               // memorize, recite, review, listen
        'status',             // in_progress, completed, abandoned
        'started_at',
        'ended_at',
        'duration_seconds',
        'ayahs_count',
        'perfect_count',      // ayahs recited perfectly
        'mistakes_count',     // ayahs with mistakes
        'notes',              // user notes
        'audio_path',         // local recording path (optional)
        'metadata',           // JSON: reciter used, script, device info, etc.
    ];

    protected function casts(): array
    {
        return [
            'started_at' => 'datetime',
            'ended_at' => 'datetime',
            'duration_seconds' => 'integer',
            'ayahs_count' => 'integer',
            'perfect_count' => 'integer',
            'mistakes_count' => 'integer',
            'metadata' => 'array',
        ];
    }

    // Relationships
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(MemorizationPlan::class);
    }

    public function sessionAyahs(): HasMany
    {
        return $this->hasMany(SessionAyah::class);
    }

    // Scopes
    public function scopeCompleted($query)
    {
        return $query->where('status', 'completed');
    }

    public function scopeInProgress($query)
    {
        return $query->where('status', 'in_progress');
    }

    public function scopeByType($query, $type)
    {
        return $query->where('type', $type);
    }

    public function scopeThisWeek($query)
    {
        return $query->where('started_at', '>=', now()->startOfWeek());
    }

    public function scopeThisMonth($query)
    {
        return $query->where('started_at', '>=', now()->startOfMonth());
    }

    // Helpers
    public function getDurationFormatted(): string
    {
        if (! $this->duration_seconds) {
            return '0:00';
        }

        $minutes = floor($this->duration_seconds / 60);
        $seconds = $this->duration_seconds % 60;

        return sprintf('%d:%02d', $minutes, $seconds);
    }

    public function getAccuracyPercent(): float
    {
        if ($this->ayahs_count === 0) {
            return 0;
        }

        return round(($this->perfect_count / $this->ayahs_count) * 100, 1);
    }

    public function isPerfect(): bool
    {
        return $this->mistakes_count === 0 && $this->ayahs_count > 0;
    }

    public function markCompleted(): void
    {
        $this->update([
            'status' => 'completed',
            'ended_at' => now(),
            'duration_seconds' => $this->started_at->diffInSeconds(now()),
        ]);
    }

    public function markAbandoned(): void
    {
        $this->update([
            'status' => 'abandoned',
            'ended_at' => now(),
            'duration_seconds' => $this->started_at->diffInSeconds(now()),
        ]);
    }
}
