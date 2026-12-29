<?php

namespace Database\Seeders;

use App\Models\Media;
use App\Models\User;
use Illuminate\Database\Seeder;

class MediaSeeder extends Seeder
{
    /**
     * Enam media contoh yang sama dengan katalog Modul 3.
     */
    public function run(): void
    {
        // Seluruh katalog contoh dimiliki creator utama agar Creator Studio
        // langsung memiliki data untuk diuji.
        $creator = User::query()->where('email', 'bowo@flipmail.id')->first();

        foreach ($this->catalog() as $item) {
            Media::updateOrCreate(
                ['title' => $item['title']],
                [...$item, 'creator_id' => $creator?->getKey()]
            );
        }
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function catalog(): array
    {
        return [
            [
                'title' => 'Neo Ronin',
                'type' => Media::TYPE_ANIME,
                'genre' => 'Aksi, Cyberpunk',
                'year' => 2026,
                'synopsis' => 'Seorang ronin tanpa klan memburu kebenaran di balik kehancuran Neo Kyoto.',
                'is_premium' => true,
                'metadata' => [
                    'episodes' => 24,
                    'duration' => 24,
                    'studio' => 'Studio Kanawa',
                ],
            ],
            [
                'title' => 'Senja di Seoul',
                'type' => Media::TYPE_DRAMA,
                'genre' => 'Romansa, Slice of Life',
                'year' => 2025,
                'synopsis' => 'Dua mantan kekasih dipertemukan kembali oleh proyek restorasi kota tua Seoul.',
                'is_premium' => true,
                'metadata' => [
                    'episodes' => 16,
                    'country' => 'Korea Selatan',
                    'air_schedule' => 'Jumat, 20.00 WIB',
                ],
            ],
            [
                'title' => 'Panel Terakhir',
                'type' => Media::TYPE_MANGA,
                'genre' => 'Aksi, Misteri',
                'year' => 2024,
                'synopsis' => 'Seorang mangaka muda menemukan bahwa panel terakhir komiknya mampu mengubah masa depan.',
                'is_premium' => false,
                'metadata' => [
                    'chapters' => 128,
                    'mangaka' => 'Raka Pradana',
                    'status' => 'ongoing',
                ],
            ],
            [
                'title' => 'Arus Waktu',
                'type' => Media::TYPE_LIGHT_NOVEL,
                'genre' => 'Fantasi, Petualangan',
                'year' => 2023,
                'synopsis' => 'Seorang pelajar terseret arus waktu dan harus kembali sebelum ingatannya terhapus.',
                'is_premium' => false,
                'metadata' => [
                    'volumes' => 6,
                    'author' => 'Nadia Ayu',
                    'status' => 'completed',
                ],
            ],
            [
                'title' => 'Orbit Hampa',
                'type' => Media::TYPE_ANIME,
                'genre' => 'Sci-Fi, Drama',
                'year' => 2026,
                'synopsis' => 'Film anime orisinal FlipPlay tentang dua astronot yang terjebak di orbit planet mati.',
                'is_premium' => true,
                'metadata' => [
                    'episodes' => 1,
                    'duration' => 118,
                    'studio' => 'FlipPlay Originals',
                ],
            ],
            [
                'title' => 'Lorong Waktu',
                'type' => Media::TYPE_DRAMA,
                'genre' => 'Misteri, Thriller',
                'year' => 2026,
                'synopsis' => 'Tim peneliti menemukan lorong bawah tanah yang menghubungkan Jakarta tahun 1998 dan 2026.',
                'is_premium' => true,
                'metadata' => [
                    'episodes' => 16,
                    'country' => 'Indonesia',
                    'air_schedule' => 'Jumat, 18.00 WIB',
                ],
            ],
        ];
    }
}
