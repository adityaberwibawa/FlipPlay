<?php

namespace Tests\Feature\Api;

use App\Models\Media;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class UserHistoryApiTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_pengguna_dapat_mencatat_kunjungan_media(): void
    {
        $user = User::factory()->create(['name' => 'Aditya Pratama']);
        $media = Media::factory()->free()->create(['title' => 'Arus Waktu']);

        $this->travelTo(Carbon::parse('2026-12-01 10:00:00'));

        $this->visit($user, $media)
            ->assertCreated()
            ->assertJsonPath('data.id', $media->id)
            ->assertJsonPath('data.visited_at', '2026-12-01T10:00:00+00:00')
            ->assertJsonPath(
                'message',
                'Kunjungan media "Arus Waktu" berhasil dicatat di riwayat Aditya Pratama.'
            );

        $this->assertDatabaseHas('media_visits', [
            'user_id' => $user->id,
            'media_id' => $media->id,
            'last_visited_at' => '2026-12-01 10:00:00',
        ]);
    }

    public function test_kunjungan_ulang_memperbarui_waktu_tanpa_duplikat_dan_media_naik_ke_urutan_teratas(): void
    {
        $user = User::factory()->create();
        $first = Media::factory()->free()->create(['title' => 'Arus Waktu']);
        $second = Media::factory()->free()->create(['title' => 'Panel Terakhir']);

        $this->travelTo(Carbon::parse('2026-12-01 10:00:00'));
        $this->visit($user, $first)->assertCreated();

        $this->travelTo(Carbon::parse('2026-12-01 10:05:00'));
        $this->visit($user, $second)->assertCreated();

        $this->travelTo(Carbon::parse('2026-12-01 10:10:00'));
        $this->visit($user, $first)->assertCreated();

        $this->assertDatabaseCount('media_visits', 2);

        $this->actingAs($user, 'api')
            ->getJson("/api/users/{$user->id}/history")
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('meta.total', 2)
            ->assertJsonPath('data.0.id', $first->id)
            ->assertJsonPath('data.0.visited_at', '2026-12-01T10:10:00+00:00')
            ->assertJsonPath('data.1.id', $second->id)
            ->assertJsonPath('data.1.visited_at', '2026-12-01T10:05:00+00:00');
    }

    public function test_daftar_riwayat_diurutkan_dari_kunjungan_terbaru_ke_terlama(): void
    {
        $user = User::factory()->create();
        $mediaList = Media::factory()->count(3)->free()->create();

        foreach ($mediaList as $index => $media) {
            $this->travelTo(Carbon::parse('2026-12-01 10:0'.$index.':00'));
            $this->visit($user, $media)->assertCreated();
        }

        $this->actingAs($user, 'api')
            ->getJson("/api/users/{$user->id}/history")
            ->assertOk()
            ->assertJsonPath('data.0.id', $mediaList[2]->id)
            ->assertJsonPath('data.1.id', $mediaList[1]->id)
            ->assertJsonPath('data.2.id', $mediaList[0]->id);
    }

    public function test_tamu_tidak_boleh_mengakses_riwayat(): void
    {
        $user = User::factory()->create();
        $media = Media::factory()->create();

        $this->getJson("/api/users/{$user->id}/history")->assertUnauthorized();
        $this->postJson("/api/users/{$user->id}/history", ['media_id' => $media->id])
            ->assertUnauthorized();
        $this->deleteJson("/api/users/{$user->id}/history/{$media->id}")->assertUnauthorized();
        $this->deleteJson("/api/users/{$user->id}/history")->assertUnauthorized();
    }

    public function test_pengguna_hanya_dapat_melihat_dan_menghapus_riwayat_miliknya_sendiri(): void
    {
        $owner = User::factory()->create(['name' => 'Aditya Pratama']);
        $other = User::factory()->create(['name' => 'Budi Santoso']);
        $media = Media::factory()->free()->create();
        $this->visit($owner, $media)->assertCreated();

        $message = 'Anda hanya dapat melihat atau menghapus riwayat kunjungan milik sendiri.';

        $this->actingAs($other, 'api')
            ->getJson("/api/users/{$owner->id}/history")
            ->assertForbidden()
            ->assertJsonPath('message', $message);

        $this->actingAs($other, 'api')
            ->postJson("/api/users/{$owner->id}/history", ['media_id' => $media->id])
            ->assertForbidden()
            ->assertJsonPath('message', $message);

        $this->actingAs($other, 'api')
            ->deleteJson("/api/users/{$owner->id}/history/{$media->id}")
            ->assertForbidden()
            ->assertJsonPath('message', $message);

        $this->actingAs($other, 'api')
            ->deleteJson("/api/users/{$owner->id}/history")
            ->assertForbidden()
            ->assertJsonPath('message', $message);

        $this->assertDatabaseHas('media_visits', [
            'user_id' => $owner->id,
            'media_id' => $media->id,
        ]);
        $this->assertDatabaseMissing('media_visits', ['user_id' => $other->id]);
    }

    public function test_pengguna_dapat_menghapus_media_tertentu_dari_riwayat(): void
    {
        $user = User::factory()->create(['name' => 'Budi Santoso']);
        $removed = Media::factory()->free()->create(['title' => 'Lorong Waktu']);
        $kept = Media::factory()->free()->create(['title' => 'Arus Waktu']);
        $this->visit($user, $removed)->assertCreated();
        $this->visit($user, $kept)->assertCreated();

        $this->actingAs($user, 'api')
            ->deleteJson("/api/users/{$user->id}/history/{$removed->id}")
            ->assertOk()
            ->assertJsonPath(
                'message',
                'Media "Lorong Waktu" berhasil dihapus dari riwayat kunjungan Budi Santoso.'
            );

        $this->assertDatabaseMissing('media_visits', [
            'user_id' => $user->id,
            'media_id' => $removed->id,
        ]);
        $this->assertDatabaseHas('media_visits', [
            'user_id' => $user->id,
            'media_id' => $kept->id,
        ]);
    }

    public function test_menghapus_media_yang_tidak_ada_di_riwayat_mengembalikan_404(): void
    {
        $user = User::factory()->create(['name' => 'Citra Lestari']);
        $media = Media::factory()->create(['title' => 'Senja di Seoul']);

        $this->actingAs($user, 'api')
            ->deleteJson("/api/users/{$user->id}/history/{$media->id}")
            ->assertNotFound()
            ->assertJsonPath(
                'message',
                'Media "Senja di Seoul" tidak ada di riwayat kunjungan Citra Lestari.'
            );
    }

    public function test_pengguna_dapat_menghapus_seluruh_riwayat_tanpa_memengaruhi_pengguna_lain(): void
    {
        $user = User::factory()->create(['name' => 'Aditya Pratama']);
        $other = User::factory()->create(['name' => 'Budi Santoso']);
        $first = Media::factory()->free()->create();
        $second = Media::factory()->free()->create();
        $this->visit($user, $first)->assertCreated();
        $this->visit($user, $second)->assertCreated();
        $this->visit($other, $first)->assertCreated();

        $this->actingAs($user, 'api')
            ->deleteJson("/api/users/{$user->id}/history")
            ->assertOk()
            ->assertJsonPath('message', 'Riwayat kunjungan Aditya Pratama berhasil dihapus.');

        $this->assertDatabaseMissing('media_visits', ['user_id' => $user->id]);
        $this->assertDatabaseHas('media_visits', [
            'user_id' => $other->id,
            'media_id' => $first->id,
        ]);
    }

    public function test_media_id_wajib_diisi_dan_harus_ada(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user, 'api')
            ->postJson("/api/users/{$user->id}/history", [])
            ->assertStatus(422)
            ->assertJsonValidationErrors('media_id');

        $this->actingAs($user, 'api')
            ->postJson("/api/users/{$user->id}/history", ['media_id' => 999])
            ->assertStatus(422)
            ->assertJsonValidationErrors('media_id');

        $this->assertDatabaseCount('media_visits', 0);
    }

    public function test_waktu_kunjungan_ditentukan_server_dan_mengabaikan_kiriman_klien(): void
    {
        $user = User::factory()->create();
        $media = Media::factory()->free()->create();

        $this->travelTo(Carbon::parse('2026-12-01 10:00:00'));

        $this->actingAs($user, 'api')
            ->postJson("/api/users/{$user->id}/history", [
                'media_id' => $media->id,
                'last_visited_at' => '2000-01-01 00:00:00',
            ])
            ->assertCreated()
            ->assertJsonPath('data.visited_at', '2026-12-01T10:00:00+00:00');

        $this->assertDatabaseHas('media_visits', [
            'user_id' => $user->id,
            'media_id' => $media->id,
            'last_visited_at' => '2026-12-01 10:00:00',
        ]);
    }

    public function test_menghapus_media_ikut_menghapus_riwayat_kunjungannya(): void
    {
        $user = User::factory()->create();
        $media = Media::factory()->free()->create();
        $this->visit($user, $media)->assertCreated();

        $media->delete();

        $this->assertDatabaseCount('media_visits', 0);
    }

    private function visit(User $user, Media $media): TestResponse
    {
        return $this->actingAs($user, 'api')->postJson("/api/users/{$user->id}/history", [
            'media_id' => $media->id,
        ]);
    }
}
