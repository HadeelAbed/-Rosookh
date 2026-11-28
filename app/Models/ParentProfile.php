<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ParentProfile extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'notification_preferences', // JSON: weekly_report, child_milestones, etc.
        'weekly_report_day',        // 0-6 (Sunday-Saturday)
        'weekly_report_time',       // HH:MM
    ];

    protected function casts(): array
    {
        return [
            'notification_preferences' => 'array',
            'weekly_report_time' => 'string',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
