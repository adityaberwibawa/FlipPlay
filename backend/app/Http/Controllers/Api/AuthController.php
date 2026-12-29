<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Services\JwtService;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function __construct(private readonly JwtService $jwt) {}

    /**
     * Mendaftarkan pengguna baru dan langsung menerbitkan token.
     *
     * Registrasi publik selalu menghasilkan role user; akun creator dibuat lewat seeder.
     */
    public function register(RegisterRequest $request): JsonResponse
    {
        $user = User::create([
            ...$request->validated(),
            'role' => User::ROLE_USER,
        ]);

        return $this->tokenResponse(
            $user,
            $this->jwt->issue($user),
            201,
            'Registrasi berhasil. Token akses telah diterbitkan.'
        );
    }

    /**
     * Memverifikasi kredensial dan menerbitkan Bearer token.
     */
    public function login(LoginRequest $request): JsonResponse
    {
        $user = User::query()
            ->where('email', $request->validated('email'))
            ->first();

        if ($user === null || ! Hash::check($request->validated('password'), $user->password)) {
            return response()->json([
                'message' => 'Email atau password salah.',
            ], 401);
        }

        return $this->tokenResponse(
            $user,
            $this->jwt->issue($user),
            200,
            'Login berhasil.'
        );
    }

    /**
     * Profil pengguna yang sedang terautentikasi.
     */
    public function me(Request $request): UserResource
    {
        return new UserResource(
            $request->user()->loadCount('media')
        );
    }

    /**
     * Mencabut token yang sedang dipakai sehingga tidak dapat digunakan lagi.
     */
    public function logout(Request $request): JsonResponse
    {
        $claims = $request->attributes->get('jwt_claims');

        if (! is_object($claims)) {
            throw new AuthenticationException('Token tidak valid.');
        }

        $this->jwt->revoke($claims);

        return response()->json([
            'message' => 'Logout berhasil. Token telah dicabut.',
        ]);
    }

    /**
     * @param  array{access_token: string, token_type: string, expires_in: int, expires_at: string, jti: string}  $token
     */
    private function tokenResponse(User $user, array $token, int $status, string $message): JsonResponse
    {
        return response()->json([
            'message' => $message,
            'access_token' => $token['access_token'],
            'token_type' => $token['token_type'],
            'expires_in' => $token['expires_in'],
            'expires_at' => $token['expires_at'],
            'user' => (new UserResource($user))->resolve(),
        ], $status);
    }
}
