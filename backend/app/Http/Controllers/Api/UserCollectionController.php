<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\AddMediaToCollectionRequest;
use App\Http\Resources\MediaResource;
use App\Models\Media;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\ValidationException;

class UserCollectionController extends Controller
{
    /**
     * Menampilkan koleksi media milik seorang pengguna.
     */
    public function index(Request $request, User $user): AnonymousResourceCollection
    {
        $filters = $request->validate([
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $media = $user->media()
            ->orderByPivot('created_at', 'desc')
            ->paginate($filters['per_page'] ?? 15)
            ->withQueryString();

        return MediaResource::collection($media);
    }

    /**
     * Custom action: menambahkan media ke koleksi pribadi pengguna.
     *
     * Aturan bisnis yang dipertahankan dari Modul 3:
     * - media yang sama tidak boleh masuk koleksi dua kali (422);
     * - media premium hanya boleh ditambahkan oleh pengguna Plus (403).
     */
    public function store(AddMediaToCollectionRequest $request, User $user): JsonResponse
    {
        $media = Media::findOrFail($request->validated('media_id'));

        if ($user->media()->where('media.id', $media->getKey())->exists()) {
            throw ValidationException::withMessages([
                'media_id' => ["Media \"{$media->title}\" sudah ada di koleksi {$user->name}."],
            ]);
        }

        if ($media->is_premium && ! $user->isPlus()) {
            abort(403, "Media \"{$media->title}\" khusus pelanggan Plus. Paket {$user->name} saat ini: {$user->plan_label}.");
        }

        try {
            $user->media()->attach($media->getKey());
        } catch (QueryException $exception) {
            // Pengaman tambahan: unique index (user_id, media_id) di database.
            if ($exception->getCode() === '23000') {
                throw ValidationException::withMessages([
                    'media_id' => ["Media \"{$media->title}\" sudah ada di koleksi {$user->name}."],
                ]);
            }

            throw $exception;
        }

        return (new MediaResource(
            $user->media()->findOrFail($media->getKey())->loadCount('users')
        ))
            ->additional([
                'message' => "Media \"{$media->title}\" berhasil ditambahkan ke koleksi {$user->name}.",
            ])
            ->response()
            ->setStatusCode(201);
    }

    /**
     * Custom action: menghapus media dari koleksi pribadi pengguna.
     */
    public function destroy(Request $request, User $user, Media $media): JsonResponse
    {
        abort_unless(
            $request->user()?->getKey() === $user->getKey(),
            403,
            'Anda hanya dapat mengubah koleksi milik sendiri.'
        );

        $detached = $user->media()->detach($media->getKey());

        if ($detached === 0) {
            abort(404, "Media \"{$media->title}\" tidak ada di koleksi {$user->name}.");
        }

        return response()->json([
            'message' => "Media \"{$media->title}\" berhasil dihapus dari koleksi {$user->name}.",
        ]);
    }
}
