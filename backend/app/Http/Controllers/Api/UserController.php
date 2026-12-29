<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class UserController extends Controller
{
    /**
     * Menampilkan daftar pengguna FlipPlay beserta jumlah media
     * yang ada di koleksinya.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $filters = $request->validate([
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $users = User::query()
            ->withCount('media')
            ->orderBy('name')
            ->paginate($filters['per_page'] ?? 15)
            ->withQueryString();

        return UserResource::collection($users);
    }

    /**
     * Menampilkan detail pengguna beserta seluruh koleksi medianya.
     */
    public function show(User $user): UserResource
    {
        $user->load([
            'media' => fn ($query) => $query->orderBy('media_user.created_at', 'desc'),
        ])->loadCount('media');

        return new UserResource($user);
    }
}
