<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AdultProfile extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'goal_type',           // surah, juz, pages, custom
        'goal_target',         // JSON: surah_id, juz_number, page_range, etc.
        'daily_target_ayahs',  // Number of ayahs per day
        'weekly_target_sessions',
        'preferred_review_time', // morning, evening, night
        'reminder_enabled',
        'reminder_time',       // HH:MM
        'current_streak',
        'longest_streak',
        'total_sessions',
        'total_ayahs_memorized',
        'last_session_at',
    ];

    protected function casts(): array
    {
        return [
            'goal_target' => 'array',
            'preferred_review_time' => 'string',
            'reminder_time' => 'string',
            'last_session_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
