<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const PLAN_FREE = 'gratis';

    public const PLAN_PLUS = 'plus';

    public const ROLE_USER = 'user';

    public const ROLE_CREATOR = 'creator';

    /**
     * @var list<string>
     */
    public const PLANS = [self::PLAN_FREE, self::PLAN_PLUS];

    /**
     * @var list<string>
     */
    public const ROLES = [self::ROLE_USER, self::ROLE_CREATOR];

    /**
     * @var array<string, string>
     */
    public const ROLE_LABELS = [
        self::ROLE_USER => 'Pengguna',
        self::ROLE_CREATOR => 'Kreator',
    ];

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'plan',
        'role',
        'password',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /**
     * Koleksi media pribadi milik pengguna (relasi many-to-many).
     *
     * @return BelongsToMany<Media, $this>
     */
    public function media(): BelongsToMany
    {
        return $this->belongsToMany(Media::class)->withTimestamps();
    }

    /**
     * Riwayat media yang pernah dikunjungi pengguna (pivot media_visits).
     *
     * @return BelongsToMany<Media, $this>
     */
    public function visitedMedia(): BelongsToMany
    {
        return $this->belongsToMany(Media::class, 'media_visits')->withPivot('last_visited_at');
    }

    /**
     * Konten yang dibuat oleh pengguna dengan role creator.
     *
     * @return HasMany<Media, $this>
     */
    public function createdMedia(): HasMany
    {
        return $this->hasMany(Media::class, 'creator_id');
    }

    public function isPlus(): bool
    {
        return $this->plan === self::PLAN_PLUS;
    }

    public function isCreator(): bool
    {
        return $this->role === self::ROLE_CREATOR;
    }

    public function hasRole(string ...$roles): bool
    {
        return in_array($this->role, $roles, true);
    }

    public function getPlanLabelAttribute(): string
    {
        return $this->isPlus() ? 'Plus' : 'Gratis';
    }

    public function getRoleLabelAttribute(): string
    {
        return self::ROLE_LABELS[$this->role] ?? $this->role;
    }
}
