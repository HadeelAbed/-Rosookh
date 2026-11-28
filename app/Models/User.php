<?php

namespace App\Models;

use App\Notifications\VerifyEmailArabic;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable implements MustVerifyEmail
{
    use HasApiTokens, HasFactory, HasRoles, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'type',           // adult, child, parent, admin
        'avatar',
        'preferences',    // JSON: theme, notifications, reciter, etc.
        'email_verified_at',
        'last_login_at',
        'is_active',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'preferences' => 'array',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'two_factor_secret' => 'encrypted',
            'two_factor_recovery_codes' => 'encrypted:array',
            'two_factor_confirmed_at' => 'datetime',
        ];
    }

    // Types
    public const TYPE_ADULT = 'adult';

    public const TYPE_CHILD = 'child';

    public const TYPE_PARENT = 'parent';

    public const TYPE_ADMIN = 'admin';

    public const TYPES = [
        self::TYPE_ADULT,
        self::TYPE_CHILD,
        self::TYPE_PARENT,
        self::TYPE_ADMIN,
    ];

    // Relationships
    public function profile()
    {
        return $this->hasOne(Profile::class);
    }

    public function adultProfile()
    {
        return $this->hasOne(AdultProfile::class);
    }

    public function childProfile()
    {
        return $this->hasOne(ChildProfile::class);
    }

    public function parentProfile()
    {
        return $this->hasOne(ParentProfile::class);
    }

    // Parent-Child relationships
    public function children()
    {
        return $this->belongsToMany(User::class, 'parent_child', 'parent_id', 'child_id')
            ->withPivot('status', 'approved_at')
            ->withTimestamps();
    }

    public function parents()
    {
        return $this->belongsToMany(User::class, 'parent_child', 'child_id', 'parent_id')
            ->withPivot('status', 'approved_at')
            ->withTimestamps();
    }

    // Sessions
    public function sessions()
    {
        return $this->hasMany(Session::class);
    }

    public function memorizationPlans()
    {
        return $this->hasMany(MemorizationPlan::class);
    }

    public function achievements()
    {
        return $this->hasMany(Achievement::class);
    }

    public function reviewQueue()
    {
        return $this->hasMany(ReviewQueue::class);
    }

    public function savedAyahs()
    {
        return $this->hasMany(SavedAyah::class);
    }

    // Scopes
    public function scopeAdults($query)
    {
        return $query->where('type', self::TYPE_ADULT);
    }

    public function scopeChildren($query)
    {
        return $query->where('type', self::TYPE_CHILD);
    }

    public function scopeParents($query)
    {
        return $query->where('type', self::TYPE_PARENT);
    }

    public function scopeAdmins($query)
    {
        return $query->where('type', self::TYPE_ADMIN);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    // Verifications
    public function sendEmailVerificationNotification(): void
    {
        $this->notify(new VerifyEmailArabic);
    }

    // Helpers
    /**
     * العامل الثاني المفعّل: "totp" لتطبيق المصادقة، "email" لرمز البريد، أو null.
     */
    public function twoFactorMethod(): ?string
    {
        if ($this->two_factor_confirmed_at !== null && filled($this->two_factor_secret)) {
            return 'totp';
        }

        if ($this->two_factor_method === 'email' && $this->hasVerifiedEmail()) {
            return 'email';
        }

        return null;
    }

    public function hasTwoFactorEnabled(): bool
    {
        return $this->twoFactorMethod() !== null;
    }

    public function isAdult(): bool
    {
        return $this->type === self::TYPE_ADULT;
    }

    public function isChild(): bool
    {
        return $this->type === self::TYPE_CHILD;
    }

    public function isParent(): bool
    {
        return $this->type === self::TYPE_PARENT;
    }

    public function isAdmin(): bool
    {
        return $this->type === self::TYPE_ADMIN;
    }

    public function getDashboardRoute(): string
    {
        return match ($this->type) {
            self::TYPE_ADULT => route('adult.dashboard'),
            self::TYPE_CHILD => route('child.dashboard'),
            self::TYPE_PARENT => route('parent.dashboard'),
            self::TYPE_ADMIN => route('admin.dashboard'),
            default => route('home'),
        };
    }

    public function getLayout(): string
    {
        return match ($this->type) {
            self::TYPE_ADULT => 'layouts.adult',
            self::TYPE_CHILD => 'layouts.child',
            self::TYPE_PARENT => 'layouts.parent',
            self::TYPE_ADMIN => 'layouts.admin',
            default => 'layouts.app',
        };
    }
}
