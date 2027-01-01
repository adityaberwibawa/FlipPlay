<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\MediaResource;
use App\Models\Media;
use App\Models\MediaVisit;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class UserHistoryController extends Controller
{
    /**
     * Menampilkan riwayat kunjungan media milik pengguna, terbaru ke lama.
     */
    public function index(Request $request, User $user): AnonymousResourceCollection
    {
        $this->authorizeOwner($request, $user);

        $filters = $request->validate([
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $media = $user->visitedMedia()
            ->orderByPivot('last_visited_at', 'desc')
            ->paginate($filters['per_page'] ?? 15)
            ->withQueryString();

        return MediaResource::collection($media);
    }

    /**
     * Mencatat kunjungan media. Media yang sama hanya muncul sekali dan
     * waktunya diperbarui bila dikunjungi kembali.
     */
    public function store(Request $request, User $user): JsonResponse
    {
        $this->authorizeOwner($request, $user);

        $data = $request->validate([
            'media_id' => ['required', 'integer', 'exists:media,id'],
        ], [
            'media_id.required' => 'ID media wajib diisi.',
            'media_id.integer' => 'ID media harus berupa angka.',
            'media_id.exists' => 'Media dengan ID tersebut tidak ada di katalog FlipPlay.',
        ]);

        $media = Media::findOrFail($data['media_id']);

        MediaVisit::query()->upsert(
            [[
                'user_id' => $user->getKey(),
                'media_id' => $media->getKey(),
                'last_visited_at' => now(),
            ]],
            ['user_id', 'media_id'],
            ['last_visited_at'],
        );

        $visited = $user->visitedMedia()->findOrFail($media->getKey());

        return (new MediaResource($visited))
            ->additional([
                'message' => "Kunjungan media \"{$media->title}\" berhasil dicatat di riwayat {$user->name}.",
            ])
            ->response()
            ->setStatusCode(201);
    }

    /**
     * Menghapus satu media dari riwayat kunjungan pengguna.
     */
    public function destroy(Request $request, User $user, Media $media): JsonResponse
    {
        $this->authorizeOwner($request, $user);

        $deleted = MediaVisit::query()
            ->where('user_id', $user->getKey())
            ->where('media_id', $media->getKey())
            ->delete();

        if ($deleted === 0) {
            abort(404, "Media \"{$media->title}\" tidak ada di riwayat kunjungan {$user->name}.");
        }

        return response()->json([
            'message' => "Media \"{$media->title}\" berhasil dihapus dari riwayat kunjungan {$user->name}.",
        ]);
    }

    /**
     * Menghapus seluruh riwayat kunjungan pengguna.
     */
    public function clear(Request $request, User $user): JsonResponse
    {
        $this->authorizeOwner($request, $user);

        MediaVisit::query()->where('user_id', $user->getKey())->delete();

        return response()->json([
            'message' => "Riwayat kunjungan {$user->name} berhasil dihapus.",
        ]);
    }

    /**
     * Riwayat kunjungan bersifat pribadi: hanya pemilik yang boleh melihat dan menghapus.
     */
    private function authorizeOwner(Request $request, User $user): void
    {
        abort_unless(
            $request->user()?->getKey() === $user->getKey(),
            403,
            'Anda hanya dapat melihat atau menghapus riwayat kunjungan milik sendiri.'
        );
    }
}
