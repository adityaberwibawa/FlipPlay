<?php

namespace App\Services;

use App\Models\JwtRevocation;
use App\Models\User;
use Carbon\CarbonImmutable;
use Firebase\JWT\BeforeValidException;
use Firebase\JWT\ExpiredException;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Firebase\JWT\SignatureInvalidException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use RuntimeException;

class JwtService
{
    /**
     * Membuat access token JWT untuk pengguna.
     *
     * @return array{access_token: string, token_type: string, expires_in: int, expires_at: string, jti: string}
     */
    public function issue(User $user): array
    {
        $now = CarbonImmutable::now();
        $ttl = (int) config('jwt.ttl', 120);
        $expiresAt = $now->addMinutes($ttl);
        $jti = (string) Str::uuid();

        $token = JWT::encode([
            'iss' => (string) config('jwt.issuer'),
            'sub' => (string) $user->getKey(),
            'role' => $user->role,
            'jti' => $jti,
            'iat' => $now->timestamp,
            'nbf' => $now->timestamp,
            'exp' => $expiresAt->timestamp,
        ], $this->secret(), 'HS256');

        return [
            'access_token' => $token,
            'token_type' => 'Bearer',
            'expires_in' => $ttl * 60,
            'expires_at' => $expiresAt->toIso8601String(),
            'jti' => $jti,
        ];
    }

    /**
     * Mengembalikan pengguna dari Bearer token, atau null bila header kosong.
     *
     * @throws AuthenticationException
     */
    public function authenticate(Request $request): ?User
    {
        $token = $request->bearerToken();

        if ($token === null || $token === '') {
            return null;
        }

        $claims = $this->decode($token);

        if (JwtRevocation::query()->where('jti', $claims->jti)->exists()) {
            throw new AuthenticationException('Token sudah dicabut. Silakan login kembali.');
        }

        $user = User::query()->find((int) $claims->sub);

        if ($user === null) {
            return null;
        }

        // Disimpan agar logout dapat mencabut jti token yang sedang dipakai.
        $request->attributes->set('jwt_claims', $claims);

        return $user;
    }

    /**
     * Memverifikasi signature, issuer, dan klaim wajib token.
     *
     * @throws AuthenticationException
     */
    public function decode(string $token): object
    {
        JWT::$leeway = (int) config('jwt.leeway', 30);

        try {
            $claims = JWT::decode($token, new Key($this->secret(), 'HS256'));
        } catch (ExpiredException) {
            throw new AuthenticationException('Token sudah kedaluwarsa. Silakan login kembali.');
        } catch (BeforeValidException) {
            throw new AuthenticationException('Token belum dapat digunakan.');
        } catch (SignatureInvalidException) {
            throw new AuthenticationException('Tanda tangan token tidak valid.');
        } catch (\UnexpectedValueException|\DomainException|\InvalidArgumentException) {
            throw new AuthenticationException('Token tidak valid.');
        }

        $issuer = (string) config('jwt.issuer');

        if (! isset($claims->iss) || ! hash_equals($issuer, (string) $claims->iss)) {
            throw new AuthenticationException('Issuer token tidak sesuai.');
        }

        if (! isset($claims->sub, $claims->jti, $claims->exp)) {
            throw new AuthenticationException('Token tidak lengkap.');
        }

        return $claims;
    }

    /**
     * Mencabut token dengan menyimpan jti sampai token kedaluwarsa.
     */
    public function revoke(object $claims): void
    {
        JwtRevocation::query()->firstOrCreate(
            ['jti' => (string) $claims->jti],
            [
                'user_id' => (int) $claims->sub,
                'expires_at' => CarbonImmutable::createFromTimestamp((int) $claims->exp),
            ]
        );
    }

    private function secret(): string
    {
        $secret = (string) config('jwt.secret');

        if ($secret === '') {
            throw new RuntimeException('JWT_SECRET belum dikonfigurasi. Jalankan php artisan config:clear setelah mengisi .env.');
        }

        return $secret;
    }
}
