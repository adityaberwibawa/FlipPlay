<?php

namespace Tests\Feature\Api;

use App\Models\Media;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MediaUploadApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
    }

    public function test_tamu_tidak_boleh_mengunggah_cover(): void
    {
        $creator = User::factory()->creator()->create();
        $media = Media::factory()->forCreator($creator)->create();

        $this->post("/api/media/{$media->id}/cover", [
            'cover' => UploadedFile::fake()->image('cover.png'),
        ], ['Accept' => 'application/json'])
            ->assertUnauthorized();
    }

    public function test_user_biasa_tidak_boleh_mengunggah_cover(): void
    {
        $user = User::factory()->create();
        $creator = User::factory()->creator()->create();
        $media = Media::factory()->forCreator($creator)->create();

        $this->actingAs($user, 'api')
            ->post("/api/media/{$media->id}/cover", [
                'cover' => UploadedFile::fake()->image('cover.png'),
            ], ['Accept' => 'application/json'])
            ->assertForbidden();
    }

    public function test_creator_lain_tidak_boleh_mengunggah_cover(): void
    {
        $owner = User::factory()->creator()->create();
        $other = User::factory()->creator()->create();
        $media = Media::factory()->forCreator($owner)->create();

        $this->actingAs($other, 'api')
            ->post("/api/media/{$media->id}/cover", [
                'cover' => UploadedFile::fake()->image('cover.png'),
            ], ['Accept' => 'application/json'])
            ->assertForbidden();
    }

    public function test_creator_dapat_mengunggah_cover_dan_mendapat_url_publik(): void
    {
        $creator = User::factory()->creator()->create();
        $media = Media::factory()->forCreator($creator)->create();

        $response = $this->actingAs($creator, 'api')
            ->post("/api/media/{$media->id}/cover", [
                'cover' => UploadedFile::fake()->image('cover.png', 800, 600),
            ], ['Accept' => 'application/json']);

        $response->assertOk()
            ->assertJsonPath('message', 'Cover media berhasil diunggah.')
            ->assertJsonPath('data.id', $media->id)
            ->assertJsonPath('data.cover_url', fn ($value) => is_string($value)
                && str_contains($value, '/storage/media/covers/'));

        $path = $media->refresh()->cover_path;

        $this->assertNotNull($path);
        Storage::disk('public')->assertExists($path);
        $this->assertSame(Storage::disk('public')->url($path), $response->json('data.cover_url'));
    }

    public function test_upload_menolak_file_yang_bukan_gambar(): void
    {
        $creator = User::factory()->creator()->create();
        $media = Media::factory()->forCreator($creator)->create();

        $this->actingAs($creator, 'api')
            ->post("/api/media/{$media->id}/cover", [
                'cover' => UploadedFile::fake()->create('dokumen.txt', 10, 'text/plain'),
            ], ['Accept' => 'application/json'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('cover');
    }

    public function test_upload_menolak_mime_yang_tidak_didukung(): void
    {
        $creator = User::factory()->creator()->create();
        $media = Media::factory()->forCreator($creator)->create();

        $this->actingAs($creator, 'api')
            ->post("/api/media/{$media->id}/cover", [
                'cover' => UploadedFile::fake()->create('cover.png', 10, 'text/plain'),
            ], ['Accept' => 'application/json'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('cover');
    }

    public function test_upload_menolak_ukuran_lebih_dari_dua_mb(): void
    {
        $creator = User::factory()->creator()->create();
        $media = Media::factory()->forCreator($creator)->create();

        $this->actingAs($creator, 'api')
            ->post("/api/media/{$media->id}/cover", [
                'cover' => UploadedFile::fake()->image('cover.jpg')->size(3000),
            ], ['Accept' => 'application/json'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('cover')
            ->assertJsonPath('errors.cover.0', 'Ukuran cover maksimal 2 MB (2048 KB).');
    }

    public function test_upload_wajib_menyertakan_file(): void
    {
        $creator = User::factory()->creator()->create();
        $media = Media::factory()->forCreator($creator)->create();

        $this->actingAs($creator, 'api')
            ->post("/api/media/{$media->id}/cover", [], ['Accept' => 'application/json'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('cover')
            ->assertJsonPath('errors.cover.0', 'File cover wajib diunggah.');
    }

    public function test_mengganti_cover_menghapus_file_lama(): void
    {
        $creator = User::factory()->creator()->create();
        $media = Media::factory()->forCreator($creator)->create();

        $this->actingAs($creator, 'api')
            ->post("/api/media/{$media->id}/cover", [
                'cover' => UploadedFile::fake()->image('pertama.png'),
            ], ['Accept' => 'application/json'])
            ->assertOk();

        $oldPath = $media->refresh()->cover_path;

        $this->actingAs($creator, 'api')
            ->post("/api/media/{$media->id}/cover", [
                'cover' => UploadedFile::fake()->image('kedua.png'),
            ], ['Accept' => 'application/json'])
            ->assertOk();

        $newPath = $media->refresh()->cover_path;

        $this->assertNotSame($oldPath, $newPath);
        Storage::disk('public')->assertMissing($oldPath);
        Storage::disk('public')->assertExists($newPath);
    }

    public function test_creator_dapat_menghapus_cover(): void
    {
        $creator = User::factory()->creator()->create();
        $media = Media::factory()->forCreator($creator)->create();

        $this->actingAs($creator, 'api')
            ->post("/api/media/{$media->id}/cover", [
                'cover' => UploadedFile::fake()->image('cover.png'),
            ], ['Accept' => 'application/json'])
            ->assertOk();

        $path = $media->refresh()->cover_path;

        $this->actingAs($creator, 'api')
            ->deleteJson("/api/media/{$media->id}/cover")
            ->assertOk()
            ->assertJsonPath('message', 'Cover media berhasil dihapus.')
            ->assertJsonPath('data.cover_url', null);

        Storage::disk('public')->assertMissing($path);
        $this->assertDatabaseHas('media', ['id' => $media->id, 'cover_path' => null]);
    }

    public function test_menghapus_cover_yang_tidak_ada_mengembalikan_404(): void
    {
        $creator = User::factory()->creator()->create();
        $media = Media::factory()->forCreator($creator)->create();

        $this->actingAs($creator, 'api')
            ->deleteJson("/api/media/{$media->id}/cover")
            ->assertNotFound()
            ->assertJsonPath('message', 'Media ini belum memiliki cover.');
    }

    public function test_menghapus_media_ikut_menghapus_file_cover(): void
    {
        $creator = User::factory()->creator()->create();
        $media = Media::factory()->forCreator($creator)->create();

        $this->actingAs($creator, 'api')
            ->post("/api/media/{$media->id}/cover", [
                'cover' => UploadedFile::fake()->image('cover.png'),
            ], ['Accept' => 'application/json'])
            ->assertOk();

        $path = $media->refresh()->cover_path;

        $this->actingAs($creator, 'api')
            ->deleteJson("/api/media/{$media->id}")
            ->assertOk();

        Storage::disk('public')->assertMissing($path);
    }
}
