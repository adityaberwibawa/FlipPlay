<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreMediaRequest;
use App\Http\Requests\UpdateMediaRequest;
use App\Http\Requests\UploadMediaCoverRequest;
use App\Http\Resources\MediaResource;
use App\Models\Media;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class MediaController extends Controller
{
    /**
     * Menampilkan daftar media beserta filter pencarian.
     *
     * Query opsional: search, type, premium, creator_id, include, per_page.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'type' => ['nullable', 'string', Rule::in(Media::TYPES)],
            'premium' => ['nullable', 'boolean'],
            'creator_id' => ['nullable', 'integer', 'exists:users,id'],
            'include' => ['nullable', 'string'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $includes = array_filter(array_map('trim', explode(',', (string) ($filters['include'] ?? ''))));

        if (array_diff($includes, ['users', 'creator']) !== []) {
            throw ValidationException::withMessages([
                'include' => ['Nilai include hanya boleh berisi users dan/atau creator.'],
            ]);
        }

        $query = Media::query()
            ->search($filters['search'] ?? null)
            ->ofType($filters['type'] ?? null)
            ->ownedBy($filters['creator_id'] ?? null);

        if ($request->has('premium')) {
            $query->premium($request->boolean('premium'));
        }

        if (in_array('users', $includes, true)) {
            $query->with('users')->withCount('users');
        }

        if (in_array('creator', $includes, true)) {
            $query->with('creator');
        }

        $media = $query
            ->orderBy('title')
            ->paginate($filters['per_page'] ?? 15)
            ->withQueryString();

        return MediaResource::collection($media);
    }

    /**
     * Menampilkan detail satu media beserta pengguna yang
     * memasukkannya ke dalam koleksi.
     */
    public function show(Media $media): MediaResource
    {
        return new MediaResource(
            $media->load(['users', 'creator'])->loadCount('users')
        );
    }

    /**
     * Menambahkan media baru ke katalog FlipPlay sebagai creator.
     */
    public function store(StoreMediaRequest $request): JsonResponse
    {
        $media = Media::create([
            ...$request->validated(),
            'creator_id' => $request->user()->getKey(),
        ]);

        return (new MediaResource($media->load('creator')))
            ->additional(['message' => 'Media berhasil ditambahkan ke katalog FlipPlay.'])
            ->response()
            ->setStatusCode(201);
    }

    /**
     * Memperbarui data media milik creator yang sedang login.
     */
    public function update(UpdateMediaRequest $request, Media $media): JsonResponse
    {
        Gate::authorize('manage', $media);

        $media->update($request->validated());

        return (new MediaResource($media->refresh()->load('creator')))
            ->additional(['message' => 'Data media berhasil diperbarui.'])
            ->response();
    }

    /**
     * Menghapus media milik creator beserta file covernya.
     */
    public function destroy(Media $media): JsonResponse
    {
        Gate::authorize('manage', $media);

        $title = $media->title;
        $coverPath = $media->cover_path;
        $media->delete();

        if ($coverPath !== null) {
            Storage::disk('public')->delete($coverPath);
        }

        return response()->json([
            'message' => "Media \"{$title}\" berhasil dihapus dari katalog.",
        ]);
    }

    /**
     * Mengunggah atau mengganti cover media.
     */
    public function uploadCover(UploadMediaCoverRequest $request, Media $media): JsonResponse
    {
        Gate::authorize('manage', $media);

        $oldCover = $media->cover_path;
        $path = $request->file('cover')->store('media/covers', 'public');

        $media->update(['cover_path' => $path]);

        if ($oldCover !== null && $oldCover !== $path) {
            Storage::disk('public')->delete($oldCover);
        }

        return (new MediaResource($media->refresh()->load('creator')))
            ->additional(['message' => 'Cover media berhasil diunggah.'])
            ->response();
    }

    /**
     * Menghapus cover media dan file publiknya.
     */
    public function destroyCover(Media $media): JsonResponse
    {
        Gate::authorize('manage', $media);

        if ($media->cover_path === null) {
            abort(404, 'Media ini belum memiliki cover.');
        }

        Storage::disk('public')->delete($media->cover_path);
        $media->update(['cover_path' => null]);

        return (new MediaResource($media->refresh()->load('creator')))
            ->additional(['message' => 'Cover media berhasil dihapus.'])
            ->response();
    }
}
