<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Achievement extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'type',               // milestone, streak, completion, quality, fun, review, listening
        'badge_key',          // Key from config/gamification.php
        'title',
        'description',
        'icon',
        'points_awarded',
        'metadata',           // JSON: related surah, juz, session_id, etc.
        'earned_at',
    ];

    protected function casts(): array
    {
        return [
            'points_awarded' => 'integer',
            'metadata' => 'array',
            'earned_at' => 'datetime',
        ];
    }

    // Relationships
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    // Scopes
    public function scopeByType($query, $type)
    {
        return $query->where('type', $type);
    }

    public function scopeRecent($query, $days = 30)
    {
        return $query->where('earned_at', '>=', now()->subDays($days));
    }

    // Helpers
    public static function getBadgeConfig(string $badgeKey, string $category = 'badges'): ?array
    {
        $config = config("gamification.{$category}.{$badgeKey}");

        return $config ?? null;
    }

    public function getConfig(): ?array
    {
        return self::getBadgeConfig($this->badge_key, 'badges');
    }

    public function getChildConfig(): ?array
    {
        return self::getBadgeConfig($this->badge_key, 'child_badges');
    }
}
