<?php

namespace Tests\Feature\Api;

use App\Models\Media;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CreatorStudioApiTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'title' => 'Neo Ronin',
            'type' => Media::TYPE_ANIME,
            'genre' => 'Aksi, Cyberpunk',
            'year' => 2026,
            'synopsis' => 'Seorang ronin tanpa klan memburu kebenaran di kota Neo Kyoto.',
            'is_premium' => true,
            'metadata' => [
                'episodes' => 24,
                'duration' => 24,
                'studio' => 'Studio Kanawa',
            ],
        ], $overrides);
    }

    public function test_tamu_tidak_boleh_menambah_media(): void
    {
        $this->postJson('/api/media', $this->payload())
            ->assertUnauthorized();
    }

    public function test_user_biasa_tidak_boleh_menambah_media(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user, 'api')
            ->postJson('/api/media', $this->payload())
            ->assertForbidden()
            ->assertJsonPath(
                'message',
                'Akses ditolak. Fitur ini hanya tersedia untuk role: creator.'
            );
    }

    public function test_creator_dapat_menambah_media_dan_menjadi_pemiliknya(): void
    {
        $creator = User::factory()->creator()->create(['name' => 'Nadia Kreator']);

        $response = $this->actingAs($creator, 'api')
            ->postJson('/api/media', $this->payload());

        $response->assertCreated()
            ->assertJsonPath('data.title', 'Neo Ronin')
            ->assertJsonPath('data.type', Media::TYPE_ANIME)
            ->assertJsonPath('data.type_label', 'Anime')
            ->assertJsonPath('data.access_label', 'Plus')
            ->assertJsonPath('data.creator_id', $creator->id)
            ->assertJsonPath('data.creator.name', 'Nadia Kreator')
            ->assertJsonPath('message', 'Media berhasil ditambahkan ke katalog FlipPlay.');

        $this->assertDatabaseHas('media', [
            'title' => 'Neo Ronin',
            'type' => Media::TYPE_ANIME,
            'creator_id' => $creator->id,
            'is_premium' => true,
        ]);
    }

    public function test_creator_menolak_judul_kosong(): void
    {
        $creator = User::factory()->creator()->create();

        $this->actingAs($creator, 'api')
            ->postJson('/api/media', $this->payload(['title' => '']))
            ->assertStatus(422)
            ->assertJsonValidationErrors('title')
            ->assertJsonPath('errors.title.0', 'Judul media wajib diisi.');
    }

    public function test_creator_menolak_judul_duplikat(): void
    {
        $creator = User::factory()->creator()->create();
        Media::factory()->create(['title' => 'Neo Ronin']);

        $this->actingAs($creator, 'api')
            ->postJson('/api/media', $this->payload(['title' => 'Neo Ronin']))
            ->assertStatus(422)
            ->assertJsonValidationErrors('title')
            ->assertJsonPath(
                'errors.title.0',
                'Judul media tersebut sudah terdaftar di katalog FlipPlay.'
            );
    }

    public function test_creator_menolak_jenis_media_tidak_dikenal(): void
    {
        $creator = User::factory()->creator()->create();

        $this->actingAs($creator, 'api')
            ->postJson('/api/media', $this->payload(['type' => 'film']))
            ->assertStatus(422)
            ->assertJsonValidationErrors('type');
    }

    public function test_creator_menolak_tahun_di_luar_rentang(): void
    {
        $creator = User::factory()->creator()->create();

        $this->actingAs($creator, 'api')
            ->postJson('/api/media', $this->payload(['year' => 1800]))
            ->assertStatus(422)
            ->assertJsonValidationErrors('year');
    }

    public function test_creator_menolak_metadata_tidak_lengkap(): void
    {
        $creator = User::factory()->creator()->create();
        $payload = $this->payload();
        unset($payload['metadata']['studio'], $payload['metadata']['duration']);

        $this->actingAs($creator, 'api')
            ->postJson('/api/media', $payload)
            ->assertStatus(422)
            ->assertJsonValidationErrors(['metadata.duration', 'metadata.studio']);
    }

    public function test_creator_dapat_memperbarui_media_miliknya(): void
    {
        $creator = User::factory()->creator()->create();
        $media = Media::factory()->forCreator($creator)->free()->create([
            'title' => 'Panel Terakhir',
        ]);

        $this->actingAs($creator, 'api')
            ->patchJson("/api/media/{$media->id}", [
                'genre' => 'Aksi, Misteri, Petualangan',
                'year' => 2025,
            ])
            ->assertOk()
            ->assertJsonPath('data.genre', 'Aksi, Misteri, Petualangan')
            ->assertJsonPath('data.year', 2025)
            ->assertJsonPath('data.creator_id', $creator->id)
            ->assertJsonPath('message', 'Data media berhasil diperbarui.');

        $this->assertDatabaseHas('media', [
            'id' => $media->id,
            'genre' => 'Aksi, Misteri, Petualangan',
            'year' => 2025,
        ]);
    }

    public function test_creator_tidak_boleh_memperbarui_media_milik_creator_lain(): void
    {
        $owner = User::factory()->creator()->create();
        $other = User::factory()->creator()->create();
        $media = Media::factory()->forCreator($owner)->create();

        $this->actingAs($other, 'api')
            ->patchJson("/api/media/{$media->id}", ['genre' => 'Diubah'])
            ->assertForbidden();

        $this->assertDatabaseMissing('media', [
            'id' => $media->id,
            'genre' => 'Diubah',
        ]);
    }

    public function test_creator_tidak_boleh_memperbarui_media_tanpa_pemilik(): void
    {
        $creator = User::factory()->creator()->create();
        $media = Media::factory()->create();

        $this->actingAs($creator, 'api')
            ->patchJson("/api/media/{$media->id}", ['genre' => 'Diubah'])
            ->assertForbidden();
    }

    public function test_creator_memperbolehkan_judul_yang_sama_pada_media_yang_sama(): void
    {
        $creator = User::factory()->creator()->create();
        $media = Media::factory()->forCreator($creator)->create(['title' => 'Arus Waktu']);

        $this->actingAs($creator, 'api')
            ->patchJson("/api/media/{$media->id}", ['title' => 'Arus Waktu'])
            ->assertOk()
            ->assertJsonPath('data.title', 'Arus Waktu');
    }

    public function test_creator_menolak_judul_milik_media_lain(): void
    {
        $creator = User::factory()->creator()->create();
        Media::factory()->forCreator($creator)->create(['title' => 'Arus Waktu']);
        $media = Media::factory()->forCreator($creator)->create(['title' => 'Lorong Waktu']);

        $this->actingAs($creator, 'api')
            ->patchJson("/api/media/{$media->id}", ['title' => 'Arus Waktu'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('title');
    }

    public function test_creator_menolak_judul_kosong_saat_update(): void
    {
        $creator = User::factory()->creator()->create();
        $media = Media::factory()->forCreator($creator)->create();

        $this->actingAs($creator, 'api')
            ->patchJson("/api/media/{$media->id}", ['title' => ''])
            ->assertStatus(422)
            ->assertJsonValidationErrors('title');
    }

    public function test_creator_dapat_menghapus_media_miliknya_dan_koleksinya(): void
    {
        $creator = User::factory()->creator()->create();
        $media = Media::factory()->forCreator($creator)->create(['title' => 'Orbit Hampa']);
        $user = User::factory()->plus()->create();
        $user->media()->attach($media);

        $this->actingAs($creator, 'api')
            ->deleteJson("/api/media/{$media->id}")
            ->assertOk()
            ->assertJsonPath(
                'message',
                'Media "Orbit Hampa" berhasil dihapus dari katalog.'
            );

        $this->assertDatabaseMissing('media', ['id' => $media->id]);
        $this->assertDatabaseMissing('media_user', ['media_id' => $media->id]);
    }

    public function test_creator_tidak_boleh_menghapus_media_milik_creator_lain(): void
    {
        $owner = User::factory()->creator()->create();
        $other = User::factory()->creator()->create();
        $media = Media::factory()->forCreator($owner)->create();

        $this->actingAs($other, 'api')
            ->deleteJson("/api/media/{$media->id}")
            ->assertForbidden();

        $this->assertDatabaseHas('media', ['id' => $media->id]);
    }
}
