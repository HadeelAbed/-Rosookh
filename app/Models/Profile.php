<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Profile extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'birth_date',
        'gender',           // male, female, prefer_not_to_say
        'country',
        'city',
        'timezone',
        'preferred_reciter',
        'preferred_riwayah',
        'preferred_script',
        'notification_preferences', // JSON
        'privacy_settings', // JSON
    ];

    protected function casts(): array
    {
        return [
            'birth_date' => 'date',
            'notification_preferences' => 'array',
            'privacy_settings' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
