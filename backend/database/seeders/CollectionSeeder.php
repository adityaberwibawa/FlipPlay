<?php

namespace Database\Seeders;

use App\Models\Media;
use App\Models\User;
use Illuminate\Database\Seeder;

class CollectionSeeder extends Seeder
{
    /**
     * Koleksi contoh untuk akun pengguna.
     */
    public function run(): void
    {
        $collections = [
            'adit@flipmail.id' => ['Panel Terakhir', 'Arus Waktu'],
        ];

        foreach ($collections as $email => $titles) {
            $user = User::where('email', $email)->first();

            if ($user === null) {
                continue;
            }

            $mediaIds = Media::whereIn('title', $titles)->pluck('id')->all();

            $user->media()->syncWithoutDetaching($mediaIds);
        }
    }
}
