<?php

namespace App\Http\Controllers;

use App\Http\Resources\MediaResource;
use App\Models\Media;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;

/**
 * Katalog PUBLIK (tanpa login), hanya baca. Tambah/ubah/hapus ada di Creator\MediaController.
 */
class MediaController extends Controller
{
    /**
     * GET /api/media?search=&type=&genre=&per_page=
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'type' => ['nullable', Rule::in(Media::TYPES)],
            'genre' => ['nullable', 'string', 'max:100'],
            'per_page' => ['nullable', 'integer', 'between:1,100'],
        ]);

        $media = Media::query()
            ->searchTitle($filters['search'] ?? null)
            ->when($filters['type'] ?? null, fn ($q, $type) => $q->where('type', $type))
            ->when($filters['genre'] ?? null, fn ($q, $genre) => $q->where('genre', $genre))
            ->with('creator:id,name')
            ->withCount('users')
            ->orderBy('title')
            ->paginate($filters['per_page'] ?? 10)
            ->withQueryString();

        return MediaResource::collection($media);
    }

    /**
     * GET /api/media/{media} - detail media + pengguna yang memasukkannya ke koleksi.
     */
    public function show(Media $media): MediaResource
    {
        $media->load(['users', 'creator:id,name'])->loadCount('users');

        return MediaResource::make($media);
    }
}
