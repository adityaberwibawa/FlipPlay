<?php

namespace Database\Factories;

use App\Models\Media;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Media>
 */
class MediaFactory extends Factory
{
    protected $model = Media::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $type = fake()->randomElement(Media::TYPES);

        return [
            'title' => fake()->unique()->sentence(3),
            'type' => $type,
            'genre' => fake()->randomElement(['Aksi', 'Fantasi', 'Misteri', 'Romansa', 'Sci-Fi']),
            'year' => fake()->numberBetween(2000, 2026),
            'synopsis' => fake()->paragraph(),
            'is_premium' => fake()->boolean(30),
            'metadata' => self::metadataFor($type),
        ];
    }

    public function anime(): static
    {
        return $this->state(fn () => [
            'type' => Media::TYPE_ANIME,
            'metadata' => self::metadataFor(Media::TYPE_ANIME),
        ]);
    }

    public function drama(): static
    {
        return $this->state(fn () => [
            'type' => Media::TYPE_DRAMA,
            'metadata' => self::metadataFor(Media::TYPE_DRAMA),
        ]);
    }

    public function manga(): static
    {
        return $this->state(fn () => [
            'type' => Media::TYPE_MANGA,
            'metadata' => self::metadataFor(Media::TYPE_MANGA),
        ]);
    }

    public function lightNovel(): static
    {
        return $this->state(fn () => [
            'type' => Media::TYPE_LIGHT_NOVEL,
            'metadata' => self::metadataFor(Media::TYPE_LIGHT_NOVEL),
        ]);
    }

    public function forCreator(User $creator): static
    {
        return $this->state(fn () => ['creator_id' => $creator->getKey()]);
    }

    public function premium(): static
    {
        return $this->state(fn () => ['is_premium' => true]);
    }

    public function free(): static
    {
        return $this->state(fn () => ['is_premium' => false]);
    }

    /**
     * Metadata contoh sesuai jenis media (mengikuti struktur Modul 3).
     *
     * @return array<string, mixed>
     */
    public static function metadataFor(string $type): array
    {
        return match ($type) {
            Media::TYPE_ANIME => [
                'episodes' => 12,
                'duration' => 24,
                'studio' => 'Studio Kanawa',
            ],
            Media::TYPE_DRAMA => [
                'episodes' => 16,
                'country' => 'Indonesia',
                'air_schedule' => 'Jumat, 20.00 WIB',
            ],
            Media::TYPE_MANGA => [
                'chapters' => 64,
                'mangaka' => 'Raka Pradana',
                'status' => 'ongoing',
            ],
            Media::TYPE_LIGHT_NOVEL => [
                'volumes' => 5,
                'author' => 'Nadia Ayu',
                'status' => 'completed',
            ],
            default => [],
        };
    }
}
