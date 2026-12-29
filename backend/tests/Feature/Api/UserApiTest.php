<?php

namespace Tests\Feature\Api;

use App\Models\Media;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_index_menampilkan_pengguna_beserta_jumlah_koleksi(): void
    {
        $user = User::factory()->plus()->create(['name' => 'Budi Santoso']);
        $user->media()->attach(Media::factory()->count(2)->create()->pluck('id'));

        User::factory()->create(['name' => 'Citra Lestari']);

        $response = $this->getJson('/api/users');

        $response->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.name', 'Budi Santoso')
            ->assertJsonPath('data.0.plan', User::PLAN_PLUS)
            ->assertJsonPath('data.0.plan_label', 'Plus')
            ->assertJsonPath('data.0.role', User::ROLE_USER)
            ->assertJsonPath('data.0.role_label', 'Pengguna')
            ->assertJsonPath('data.0.media_count', 2)
            ->assertJsonPath('data.1.media_count', 0)
            ->assertJsonMissingPath('data.0.password');
    }

    public function test_show_menampilkan_detail_pengguna_dan_koleksinya(): void
    {
        $user = User::factory()->create(['name' => 'Aditya Pratama']);
        $media = Media::factory()->free()->create(['title' => 'Arus Waktu']);
        $user->media()->attach($media);

        $response = $this->getJson("/api/users/{$user->id}");

        $response->assertOk()
            ->assertJsonPath('data.name', 'Aditya Pratama')
            ->assertJsonPath('data.media_count', 1)
            ->assertJsonPath('data.media.0.title', 'Arus Waktu');
    }

    public function test_show_mengembalikan_404_untuk_pengguna_yang_tidak_ada(): void
    {
        $this->getJson('/api/users/999')->assertNotFound();
    }

    public function test_endpoint_info_api_dapat_diakses(): void
    {
        $this->getJson('/api')
            ->assertOk()
            ->assertJsonPath('name', 'FlipPlay')
            ->assertJsonStructure(['name', 'version', 'endpoints' => [
                'public', 'auth', 'collection',
            ]]);
    }
}
