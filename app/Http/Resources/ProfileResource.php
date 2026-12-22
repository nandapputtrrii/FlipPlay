<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Data akun milik pengguna sendiri (register, login, /api/me). Memuat email.
 * Untuk pengguna lain dipakai UserResource yang tidak membuka email.
 *
 * @mixin \App\Models\User
 */
class ProfileResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'role' => $this->role,
            'created_at' => $this->created_at,
        ];
    }
}
