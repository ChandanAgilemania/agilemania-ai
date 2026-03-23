<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    const ROLE_FREE = 'free';
    const ROLE_PRO = 'pro';
    const ROLE_PRO_PLUS = 'pro_plus';
    const ROLE_ELITE = 'elite';
    const ROLE_ADMIN = 'admin';

    const ALL_ROLES = ['free', 'pro', 'pro_plus', 'elite', 'admin'];
    const PAID_ROLES = ['pro', 'pro_plus', 'elite'];

    const DEFAULT_FREE_CREDITS = 5;
    const DEFAULT_PRO_CREDITS = 50;
    const DEFAULT_PRO_PLUS_CREDITS = 100;
    const DEFAULT_ELITE_CREDITS = 500;

    const TIER_CREDITS = [
        'free' => 5,
        'pro' => 50,
        'pro_plus' => 100,
        'elite' => 500,
    ];

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'credits',
        'provider',
        'provider_id',
        'avatar',
        'linkedin_url',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
        'credits' => 'integer',
    ];

    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    public function isPaid(): bool
    {
        return $this->isPaidTier();
    }

    public function isPaidTier(): bool
    {
        return in_array($this->role, self::PAID_ROLES);
    }

    public function isPro(): bool
    {
        return $this->role === self::ROLE_PRO;
    }

    public function isProPlus(): bool
    {
        return $this->role === self::ROLE_PRO_PLUS;
    }

    public function isElite(): bool
    {
        return $this->role === self::ROLE_ELITE;
    }

    public function isFree(): bool
    {
        return $this->role === self::ROLE_FREE;
    }

    public function hasCredits(int $amount = 1): bool
    {
        return $this->credits >= $amount;
    }

    public function creditTransactions(): HasMany
    {
        return $this->hasMany(CreditTransaction::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function profile(): HasOne
    {
        return $this->hasOne(UserProfile::class);
    }

    public function documents(): HasMany
    {
        return $this->hasMany(Document::class);
    }

    public function linkedinSnapshots(): HasMany
    {
        return $this->hasMany(LinkedinSnapshot::class);
    }

    public function evaluations(): HasMany
    {
        return $this->hasMany(Evaluation::class);
    }

    public function analysisCaches(): HasMany
    {
        return $this->hasMany(AnalysisCache::class);
    }
}
