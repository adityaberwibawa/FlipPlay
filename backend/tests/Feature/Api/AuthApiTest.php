<?php

namespace Tests\Feature\Api;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthApiTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function registerPayload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Pengguna Baru',
            'email' => 'pengguna.baru@flipmail.id',
            'password' => 'rahasia123',
        ], $overrides);
    }

    public function test_register_membuat_role_user_dan_mengembalikan_token(): void
    {
        $response = $this->postJson('/api/auth/register', $this->registerPayload());

        $response->assertCreated()
            ->assertJsonPath('token_type', 'Bearer')
            ->assertJsonPath('user.role', User::ROLE_USER)
            ->assertJsonPath('user.role_label', 'Pengguna')
            ->assertJsonStructure([
                'message', 'access_token', 'token_type', 'expires_in',
                'expires_at', 'user' => ['id', 'name', 'email', 'plan', 'role'],
            ]);

        $token = $response->json('access_token');
        $user = User::where('email', 'pengguna.baru@flipmail.id')->firstOrFail();

        $this->assertTrue(Hash::check('rahasia123', $user->password));

        $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson('/api/auth/me')
            ->assertOk()
            ->assertJsonPath('data.id', $user->id)
            ->assertJsonPath('data.role', User::ROLE_USER);
    }

    public function test_register_mengabaikan_role_creator_dari_request(): void
    {
        $this->postJson('/api/auth/register', $this->registerPayload([
            'email' => 'kreator.baru@flipmail.id',
            'role' => User::ROLE_CREATOR,
        ]))
            ->assertCreated()
            ->assertJsonPath('user.role', User::ROLE_USER)
            ->assertJsonPath('user.role_label', 'Pengguna');

        $this->assertDatabaseHas('users', [
            'email' => 'kreator.baru@flipmail.id',
            'role' => User::ROLE_USER,
        ]);
    }

    public function test_register_mengabaikan_role_yang_tidak_dikenal(): void
    {
        $this->postJson('/api/auth/register', $this->registerPayload([
            'role' => 'admin',
        ]))
            ->assertCreated()
            ->assertJsonPath('user.role', User::ROLE_USER);

        $this->assertDatabaseHas('users', [
            'email' => 'pengguna.baru@flipmail.id',
            'role' => User::ROLE_USER,
        ]);
    }

    public function test_register_menolak_email_duplikat(): void
    {
        User::factory()->create(['email' => 'pengguna.baru@flipmail.id']);

        $this->postJson('/api/auth/register', $this->registerPayload())
            ->assertStatus(422)
            ->assertJsonValidationErrors('email');
    }

    public function test_login_berhasil_dengan_email_dan_password_benar(): void
    {
        $user = User::factory()->create([
            'email' => 'aditya@flipmail.id',
            'password' => Hash::make('password'),
        ]);

        $response = $this->postJson('/api/auth/login', [
            'email' => 'ADITYA@FLIPMAIL.ID',
            'password' => 'password',
        ]);

        $response->assertOk()
            ->assertJsonPath('message', 'Login berhasil.')
            ->assertJsonPath('token_type', 'Bearer')
            ->assertJsonPath('user.id', $user->id)
            ->assertJsonPath('user.role', User::ROLE_USER)
            ->assertJsonStructure(['access_token', 'expires_in', 'expires_at']);
    }

    public function test_login_menolak_password_salah(): void
    {
        User::factory()->create([
            'email' => 'aditya@flipmail.id',
            'password' => Hash::make('password'),
        ]);

        $this->postJson('/api/auth/login', [
            'email' => 'aditya@flipmail.id',
            'password' => 'password-salah',
        ])
            ->assertUnauthorized()
            ->assertJsonPath('message', 'Email atau password salah.');
    }

    public function test_login_menolak_email_yang_tidak_terdaftar(): void
    {
        $this->postJson('/api/auth/login', [
            'email' => 'tidak.ada@flipmail.id',
            'password' => 'password',
        ])
            ->assertUnauthorized()
            ->assertJsonPath('message', 'Email atau password salah.');
    }

    public function test_me_membutuhkan_token(): void
    {
        $this->getJson('/api/auth/me')
            ->assertUnauthorized()
            ->assertJsonPath(
                'message',
                'Autentikasi diperlukan. Kirim header Authorization: Bearer <token>.'
            );
    }

    public function test_me_menolak_token_tidak_valid(): void
    {
        $this->withHeader('Authorization', 'Bearer bukan-token-jwt')
            ->getJson('/api/auth/me')
            ->assertUnauthorized()
            ->assertJsonPath('message', 'Token tidak valid.');
    }

    public function test_me_menolak_token_kedaluwarsa(): void
    {
        $user = User::factory()->create([
            'email' => 'aditya@flipmail.id',
            'password' => Hash::make('password'),
        ]);

        config(['jwt.ttl' => -120]);

        $token = $this->postJson('/api/auth/login', [
            'email' => $user->email,
            'password' => 'password',
        ])->json('access_token');

        $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson('/api/auth/me')
            ->assertUnauthorized()
            ->assertJsonPath('message', 'Token sudah kedaluwarsa. Silakan login kembali.');
    }

    public function test_me_menolak_token_dengan_signature_berbeda(): void
    {
        $user = User::factory()->create([
            'email' => 'aditya@flipmail.id',
            'password' => Hash::make('password'),
        ]);

        $token = $this->postJson('/api/auth/login', [
            'email' => $user->email,
            'password' => 'password',
        ])->json('access_token');

        config(['jwt.secret' => 'secret-yang-berbeda']);

        $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson('/api/auth/me')
            ->assertUnauthorized();
    }

    public function test_me_menolak_token_yang_diubah(): void
    {
        $user = User::factory()->create([
            'email' => 'aditya@flipmail.id',
            'password' => Hash::make('password'),
        ]);

        $token = $this->postJson('/api/auth/login', [
            'email' => $user->email,
            'password' => 'password',
        ])->json('access_token');

        $this->withHeader('Authorization', 'Bearer '.substr($token, 0, -2).'xx')
            ->getJson('/api/auth/me')
            ->assertUnauthorized();
    }

    public function test_logout_mencabut_token_sehingga_tidak_bisa_dipakai_lagi(): void
    {
        $user = User::factory()->create([
            'email' => 'aditya@flipmail.id',
            'password' => Hash::make('password'),
        ]);

        $token = $this->postJson('/api/auth/login', [
            'email' => $user->email,
            'password' => 'password',
        ])->json('access_token');

        $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson('/api/auth/logout')
            ->assertOk()
            ->assertJsonPath('message', 'Logout berhasil. Token telah dicabut.');

        $this->assertDatabaseCount('jwt_revocations', 1);

        // Di feature test, instance guard dapat bertahan antar-request.
        $this->app['auth']->forgetGuards();

        $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson('/api/auth/me')
            ->assertUnauthorized()
            ->assertJsonPath('message', 'Token sudah dicabut. Silakan login kembali.');
    }

    public function test_logout_membutuhkan_token(): void
    {
        $this->postJson('/api/auth/logout')->assertUnauthorized();
    }
}
