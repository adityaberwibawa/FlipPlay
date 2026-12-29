<?php

namespace App\Policies;

use App\Models\Media;
use App\Models\User;

class MediaPolicy
{
    /**
     * Creator hanya boleh mengelola konten yang ia buat sendiri.
     */
    public function manage(User $user, Media $media): bool
    {
        return $user->isCreator()
            && $media->creator_id !== null
            && $media->creator_id === $user->getKey();
    }
}
