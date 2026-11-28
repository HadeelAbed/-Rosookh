<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Feedback extends Model
{
    use HasFactory;

    protected $table = 'feedback';

    protected $fillable = [
        'user_id',
        'name',
        'email',
        'type',
        'message',
        'page_url',
        'status',
    ];

    public const TYPES = [
        'suggestion' => 'اقتراح',
        'problem' => 'مشكلة',
        'praise' => 'إعجاب',
        'other' => 'أخرى',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function getTypeLabelAttribute(): string
    {
        return self::TYPES[$this->type] ?? $this->type;
    }

    public function scopeUnread($query)
    {
        return $query->where('status', 'new');
    }
}
