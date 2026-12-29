<?php

namespace App\Models;

use Database\Factories\MediaFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Facades\Storage;

class Media extends Model
{
    /** @use HasFactory<MediaFactory> */
    use HasFactory;

    public const TYPE_ANIME = 'anime';

    public const TYPE_DRAMA = 'drama';

    public const TYPE_MANGA = 'manga';

    public const TYPE_LIGHT_NOVEL = 'light_novel';

    /**
     * Daftar jenis media yang didukung FlipPlay.
     *
     * @var list<string>
     */
    public const TYPES = [
        self::TYPE_ANIME,
        self::TYPE_DRAMA,
        self::TYPE_MANGA,
        self::TYPE_LIGHT_NOVEL,
    ];

    /**
     * Label jenis media untuk kebutuhan tampilan.
     *
     * @var array<string, string>
     */
    public const TYPE_LABELS = [
        self::TYPE_ANIME => 'Anime',
        self::TYPE_DRAMA => 'Drama',
        self::TYPE_MANGA => 'Manga',
        self::TYPE_LIGHT_NOVEL => 'Light Novel',
    ];

    /**
     * Nama tabel mengikuti bentuk tunggal "media" (bukan "medias").
     */
    protected $table = 'media';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'title',
        'type',
        'creator_id',
        'genre',
        'year',
        'synopsis',
        'is_premium',
        'metadata',
        'cover_path',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'year' => 'integer',
            'is_premium' => 'boolean',
            'metadata' => 'array',
        ];
    }

    /**
     * Pengguna yang memasukkan media ini ke koleksinya.
     *
     * @return BelongsToMany<User, $this>
     */
    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class)->withTimestamps();
    }

    /**
     * Creator yang memiliki konten ini.
     *
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'creator_id');
    }

    /**
     * Filter judul media (pencarian tidak membedakan huruf besar/kecil).
     */
    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        $term = trim((string) $term);

        return $term === ''
            ? $query
            : $query->where('title', 'like', "%{$term}%");
    }

    /**
     * Filter berdasarkan jenis media.
     */
    public function scopeOfType(Builder $query, ?string $type): Builder
    {
        return $type === null || $type === ''
            ? $query
            : $query->where('type', $type);
    }

    /**
     * Filter media premium/non-premium.
     */
    public function scopePremium(Builder $query, ?bool $premium): Builder
    {
        return $premium === null
            ? $query
            : $query->where('is_premium', $premium);
    }

    /**
     * Filter media berdasarkan creator pemilik konten.
     */
    public function scopeOwnedBy(Builder $query, ?int $creatorId): Builder
    {
        return $creatorId === null
            ? $query
            : $query->where('creator_id', $creatorId);
    }

    public function getCoverUrlAttribute(): ?string
    {
        return $this->cover_path === null
            ? null
            : Storage::disk('public')->url($this->cover_path);
    }

    public function getTypeLabelAttribute(): string
    {
        return self::TYPE_LABELS[$this->type] ?? $this->type;
    }

    public function getAccessLabelAttribute(): string
    {
        return $this->is_premium ? 'Plus' : 'Gratis';
    }
}
