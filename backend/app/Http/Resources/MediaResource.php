<?php

namespace App\Http\Resources;

use App\Models\Media;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Carbon;

/**
 * @mixin Media
 */
class MediaResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'type' => $this->type,
            'type_label' => $this->type_label,
            'genre' => $this->genre,
            'year' => $this->year,
            'synopsis' => $this->synopsis,
            'is_premium' => $this->is_premium,
            'access_label' => $this->access_label,
            'metadata' => (object) ($this->metadata ?? []),
            'cover_url' => $this->cover_url,
            'creator_id' => $this->creator_id,
            'creator' => $this->whenLoaded('creator', fn () => $this->creator === null ? null : [
                'id' => $this->creator->id,
                'name' => $this->creator->name,
                'role' => $this->creator->role,
                'role_label' => $this->creator->role_label,
            ]),

            // Relasi hanya muncul jika memang di-load (whenLoaded),
            // sehingga endpoint daftar tetap ringan.
            'users_count' => $this->whenCounted('users'),
            'users' => UserResource::collection($this->whenLoaded('users')),
            'added_at' => $this->whenPivotLoaded('media_user', function () {
                return $this->pivot->created_at?->toIso8601String();
            }),
            'visited_at' => $this->whenPivotLoaded('media_visits', function () {
                return $this->pivot->last_visited_at === null
                    ? null
                    : Carbon::parse($this->pivot->last_visited_at)->toIso8601String();
            }),

            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
