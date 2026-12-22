<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Facades\Storage;

class Media extends Model
{
    use HasFactory;

    public const TYPE_ANIME = 'anime';
    public const TYPE_MANGA = 'manga';
    public const TYPES = [self::TYPE_ANIME, self::TYPE_MANGA];

    // Nama tabel di-set eksplisit: "media" sudah bentuk jamak sekaligus tunggal.
    protected $table = 'media';

    public const POSTER_DISK = 'public';
    public const POSTER_DIR = 'posters';

    // poster_path & created_by sengaja tidak mass-assignable; keduanya diisi server, bukan klien.
    protected $fillable = [
        'title',
        'type',
        'genre',
        'release_year',
        'episodes',
        'chapters',
    ];

    protected function casts(): array
    {
        return [
            'release_year' => 'integer',
            'episodes' => 'integer',
            'chapters' => 'integer',
        ];
    }

    /**
     * Pengguna yang memasukkan media ini ke koleksinya (many-to-many).
     */
    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'media_user')->withTimestamps();
    }

    /**
     * Creator pemilik konten ini.
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * URL publik poster (null bila belum ada). Memakai host request saat ini,
     * jadi tetap benar walau APP_URL di .env belum disesuaikan.
     */
    protected function posterUrl(): Attribute
    {
        return Attribute::get(fn () => $this->poster_path ? asset('storage/'.$this->poster_path) : null);
    }

    /**
     * Hapus file poster dari disk dan kosongkan kolomnya (tanpa menyimpan model).
     */
    public function deletePosterFile(): void
    {
        if ($this->poster_path) {
            Storage::disk(self::POSTER_DISK)->delete($this->poster_path);
            $this->poster_path = null;
        }
    }

    /**
     * Padanan getDetails() dari Modul 3:
     * "Jujutsu Kaisen | Action | 2020 | 24 episodes"
     */
    protected function details(): Attribute
    {
        return Attribute::get(function () {
            if ($this->type === self::TYPE_ANIME) {
                $label = $this->episodes === 1 ? 'episode' : 'episodes';
                $extra = "{$this->episodes} {$label}";
            } else {
                $label = $this->chapters === 1 ? 'chapter' : 'chapters';
                $extra = "{$this->chapters} {$label}";
            }

            return "{$this->title} | {$this->genre} | {$this->release_year} | {$extra}";
        });
    }

    /**
     * Padanan searchByTitle() dari Modul 3. Pemakaian: Media::searchTitle('jujutsu')
     */
    public function scopeSearchTitle(Builder $query, ?string $keyword): Builder
    {
        $keyword = trim((string) $keyword);

        return $keyword === ''
            ? $query
            : $query->where('title', 'like', '%'.addcslashes($keyword, '%_\\').'%');
    }
}
