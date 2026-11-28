<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ChildProfile extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'nickname',           // Display name (not real name)
        'birth_year',         // Year only for age calculation
        'avatar_id',          // Reference to preset avatar
        'theme_color',        // Child's chosen theme color
        'companion_id',       // Visual companion character
        'current_level',      // Gamification level
        'total_points',
        'total_stars',
        'current_streak',
        'longest_streak',
        'last_activity_at',
        'parent_notes',       // Private notes from parent
    ];

    protected function casts(): array
    {
        return [
            'birth_year' => 'integer',
            'current_level' => 'integer',
            'total_points' => 'integer',
            'total_stars' => 'integer',
            'current_streak' => 'integer',
            'longest_streak' => 'integer',
            'last_activity_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function getAge(): int
    {
        return now()->year - $this->birth_year;
    }

    public function getLevelName(): string
    {
        $levels = config('gamification.child_level_names');

        return $levels[$this->current_level] ?? 'مستوى '.$this->current_level;
    }

    public function getNextLevelProgress(): float
    {
        $levels = config('gamification.child_levels');
        $currentMin = $levels[$this->current_level] ?? 0;
        $nextMin = $levels[$this->current_level + 1] ?? $currentMin + 100;

        if ($nextMin <= $currentMin) {
            return 100;
        }

        return min(100, (($this->total_points - $currentMin) / ($nextMin - $currentMin)) * 100);
    }
}
