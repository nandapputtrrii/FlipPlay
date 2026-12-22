<?php

namespace App\Policies;

use App\Models\Media;
use App\Models\User;
use Illuminate\Auth\Access\Response;

/**
 * Kepemilikan konten di Creator Studio: creator hanya boleh mengelola konten miliknya sendiri.
 * (Pengecekan role "creator" dilakukan di middleware; policy ini lapisan kedua.)
 */
class MediaPolicy
{
    public function view(User $user, Media $media): Response
    {
        return $this->owns($user, $media);
    }

    public function update(User $user, Media $media): Response
    {
        return $this->owns($user, $media);
    }

    public function delete(User $user, Media $media): Response
    {
        return $this->owns($user, $media);
    }

    private function owns(User $user, Media $media): Response
    {
        return $user->isCreator() && (int) $media->created_by === (int) $user->id
            ? Response::allow()
            : Response::deny('Anda hanya dapat mengelola konten milik Anda sendiri.');
    }
}
