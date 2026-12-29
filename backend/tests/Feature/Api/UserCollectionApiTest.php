<?php

namespace Tests\Feature\Api;

use App\Models\Media;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserCollectionApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_index_menampilkan_koleksi_media_pengguna(): void
    {
        $user = User::factory()->create();
        $media = Media::factory()->count(2)->create();
        $user->media()->attach($media->pluck('id'));

        $response = $this->getJson("/api/users/{$user->id}/collection");

        $response->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('meta.total', 2)
            ->assertJsonStructure([
                'data' => [['id', 'title', 'type', 'added_at']],
            ]);
    }

    public function test_index_mengembalikan_404_untuk_pengguna_yang_tidak_ada(): void
    {
        $this->getJson('/api/users/999/collection')
            ->assertNotFound();
    }

    public function test_tamu_tidak_boleh_menambahkan_media_ke_koleksi(): void
    {
        $user = User::factory()->create();
        $media = Media::factory()->free()->create();

        $this->postJson("/api/users/{$user->id}/collection", [
            'media_id' => $media->id,
        ])->assertUnauthorized();
    }

    public function test_pengguna_tidak_boleh_mengubah_koleksi_pengguna_lain(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $media = Media::factory()->free()->create();

        $this->actingAs($other, 'api')
            ->postJson("/api/users/{$owner->id}/collection", [
                'media_id' => $media->id,
            ])
            ->assertForbidden()
            ->assertJsonPath('message', 'This action is unauthorized.');
    }

    public function test_pengguna_gratis_dapat_menambahkan_media_gratis_ke_koleksi(): void
    {
        $user = User::factory()->gratis()->create(['name' => 'Aditya Pratama']);
        $media = Media::factory()->free()->create(['title' => 'Panel Terakhir']);

        $response = $this->actingAs($user, 'api')
            ->postJson("/api/users/{$user->id}/collection", [
                'media_id' => $media->id,
            ]);

        $response->assertCreated()
            ->assertJsonPath('data.id', $media->id)
            ->assertJsonPath('data.added_at', fn ($value) => $value !== null)
            ->assertJsonPath(
                'message',
                'Media "Panel Terakhir" berhasil ditambahkan ke koleksi Aditya Pratama.'
            );

        $this->assertDatabaseHas('media_user', [
            'user_id' => $user->id,
            'media_id' => $media->id,
        ]);
    }

    public function test_media_yang_sama_tidak_boleh_masuk_koleksi_dua_kali(): void
    {
        $user = User::factory()->create(['name' => 'Aditya Pratama']);
        $media = Media::factory()->free()->create(['title' => 'Arus Waktu']);
        $user->media()->attach($media);

        $this->actingAs($user, 'api')
            ->postJson("/api/users/{$user->id}/collection", [
                'media_id' => $media->id,
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('media_id')
            ->assertJsonPath(
                'errors.media_id.0',
                'Media "Arus Waktu" sudah ada di koleksi Aditya Pratama.'
            );

        $this->assertDatabaseCount('media_user', 1);
    }

    public function test_pengguna_gratis_tidak_boleh_menambahkan_media_premium(): void
    {
        $user = User::factory()->gratis()->create([
            'name' => 'Aditya Pratama',
        ]);
        $media = Media::factory()->premium()->create(['title' => 'Neo Ronin']);

        $this->actingAs($user, 'api')
            ->postJson("/api/users/{$user->id}/collection", [
                'media_id' => $media->id,
            ])
            ->assertForbidden()
            ->assertJsonPath(
                'message',
                'Media "Neo Ronin" khusus pelanggan Plus. Paket Aditya Pratama saat ini: Gratis.'
            );

        $this->assertDatabaseCount('media_user', 0);
    }

    public function test_pengguna_plus_dapat_menambahkan_media_premium(): void
    {
        $user = User::factory()->plus()->create();
        $media = Media::factory()->premium()->create();

        $this->actingAs($user, 'api')
            ->postJson("/api/users/{$user->id}/collection", [
                'media_id' => $media->id,
            ])->assertCreated();

        $this->assertDatabaseHas('media_user', [
            'user_id' => $user->id,
            'media_id' => $media->id,
        ]);
    }

    public function test_media_id_wajib_diisi_dan_harus_ada(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user, 'api')
            ->postJson("/api/users/{$user->id}/collection", [])
            ->assertStatus(422)
            ->assertJsonValidationErrors('media_id');

        $this->actingAs($user, 'api')
            ->postJson("/api/users/{$user->id}/collection", ['media_id' => 999])
            ->assertStatus(422)
            ->assertJsonValidationErrors('media_id');
    }

    public function test_pengguna_dapat_menghapus_media_dari_koleksi(): void
    {
        $user = User::factory()->create(['name' => 'Budi Santoso']);
        $media = Media::factory()->free()->create(['title' => 'Lorong Waktu']);
        $user->media()->attach($media);

        $this->actingAs($user, 'api')
            ->deleteJson("/api/users/{$user->id}/collection/{$media->id}")
            ->assertOk()
            ->assertJsonPath(
                'message',
                'Media "Lorong Waktu" berhasil dihapus dari koleksi Budi Santoso.'
            );

        $this->assertDatabaseMissing('media_user', [
            'user_id' => $user->id,
            'media_id' => $media->id,
        ]);
    }

    public function test_menghapus_media_yang_tidak_ada_di_koleksi_mengembalikan_404(): void
    {
        $user = User::factory()->create(['name' => 'Citra Lestari']);
        $media = Media::factory()->create(['title' => 'Senja di Seoul']);

        $this->actingAs($user, 'api')
            ->deleteJson("/api/users/{$user->id}/collection/{$media->id}")
            ->assertNotFound()
            ->assertJsonPath(
                'message',
                'Media "Senja di Seoul" tidak ada di koleksi Citra Lestari.'
            );
    }
}
