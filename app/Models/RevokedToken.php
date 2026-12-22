<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Daftar "jti" token yang sudah di-logout. JWT bersifat stateless, jadi
 * logout dilakukan dengan mencatat ID token ini sampai masa berlakunya habis.
 */
class RevokedToken extends Model
{
    public $timestamps = false;

    protected $fillable = ['jti', 'expires_at'];

    protected function casts(): array
    {
        return ['expires_at' => 'datetime'];
    }
}
