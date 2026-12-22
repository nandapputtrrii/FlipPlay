<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    // "role" sengaja TIDAK mass-assignable: pengguna tidak boleh menaikkan rolenya sendiri lewat request.
    protected $fillable = [
        'name',
        'email',
        'password',
    ];

    public const ROLE_USER = 'user';
    public const ROLE_CREATOR = 'creator';
    public const ROLES = [self::ROLE_USER, self::ROLE_CREATOR];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /**
     * Koleksi media milik pengguna (padanan User::$collection di Modul 3).
     */
    public function collection(): BelongsToMany
    {
        return $this->belongsToMany(Media::class, 'media_user')->withTimestamps();
    }

    /**
     * Konten yang dibuat pengguna ini lewat Creator Studio.
     */
    public function createdMedia(): HasMany
    {
        return $this->hasMany(Media::class, 'created_by');
    }

    public function isCreator(): bool
    {
        return $this->role === self::ROLE_CREATOR;
    }
}
