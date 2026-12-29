<?php

namespace Tests\Feature\Api;

use App\Models\Media;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MediaApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_index_menampilkan_daftar_media_dengan_paginasi(): void
    {
        Media::factory()->count(3)->create();

        $response = $this->getJson('/api/media');

        $response->assertOk()
            ->assertJsonCount(3, 'data')
            ->assertJsonStructure([
                'data' => [[
                    'id', 'title', 'type', 'type_label', 'genre', 'year',
                    'synopsis', 'is_premium', 'access_label', 'metadata',
                    'cover_url', 'creator_id',
                    'created_at', 'updated_at',
                ]],
                'links',
                'meta',
            ]);
    }

    public function test_index_dapat_mencari_media_berdasarkan_judul(): void
    {
        Media::factory()->create(['title' => 'Arus Waktu']);
        Media::factory()->create(['title' => 'Lorong Waktu']);
        Media::factory()->create(['title' => 'Panel Terakhir']);

        $response = $this->getJson('/api/media?search=waktu');

        $response->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('meta.total', 2);
    }

    public function test_index_dapat_memfilter_berdasarkan_jenis_dan_status_premium(): void
    {
        Media::factory()->anime()->premium()->create(['title' => 'Anime Plus']);
        Media::factory()->anime()->free()->create(['title' => 'Anime Gratis']);
        Media::factory()->drama()->premium()->create(['title' => 'Drama Plus']);

        $response = $this->getJson('/api/media?type=anime&premium=1');

        $response->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.title', 'Anime Plus');
    }

    public function test_index_dapat_memfilter_media_berdasarkan_creator(): void
    {
        $creator = User::factory()->creator()->create(['name' => 'Nadia Kreator']);
        $other = User::factory()->creator()->create();

        $owned = Media::factory()->forCreator($creator)->create(['title' => 'Konten Nadia']);
        Media::factory()->forCreator($other)->create(['title' => 'Konten Lain']);

        $response = $this->getJson("/api/media?creator_id={$creator->id}&include=creator");

        $response->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $owned->id)
            ->assertJsonPath('data.0.creator.name', 'Nadia Kreator')
            ->assertJsonPath('data.0.creator.role', User::ROLE_CREATOR);
    }

    public function test_index_menolak_nilai_include_yang_tidak_dikenal(): void
    {
        $this->getJson('/api/media?include=users,rahasia')
            ->assertStatus(422)
            ->assertJsonValidationErrors('include');
    }

    public function test_index_menolak_nilai_filter_yang_tidak_valid(): void
    {
        $this->getJson('/api/media?type=film')
            ->assertStatus(422)
            ->assertJsonValidationErrors('type');
    }

    public function test_show_menampilkan_detail_media_beserta_pengguna_dan_creator(): void
    {
        $creator = User::factory()->creator()->create(['name' => 'Nadia Kreator']);
        $media = Media::factory()->forCreator($creator)->create(['title' => 'Neo Ronin']);
        $user = User::factory()->plus()->create(['name' => 'Budi Santoso']);
        $user->media()->attach($media);

        $response = $this->getJson("/api/media/{$media->id}");

        $response->assertOk()
            ->assertJsonPath('data.id', $media->id)
            ->assertJsonPath('data.title', 'Neo Ronin')
            ->assertJsonPath('data.creator.name', 'Nadia Kreator')
            ->assertJsonPath('data.users_count', 1)
            ->assertJsonPath('data.users.0.name', 'Budi Santoso');
    }

    public function test_show_mengembalikan_404_untuk_media_yang_tidak_ada(): void
    {
        $this->getJson('/api/media/999')
            ->assertNotFound()
            ->assertJsonPath('message', 'Endpoint atau data yang diminta tidak ditemukan.');
    }
}
