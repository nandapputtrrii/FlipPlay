<?php

namespace App\Http\Controllers\Creator;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreMediaRequest;
use App\Http\Requests\UpdateMediaRequest;
use App\Http\Requests\UploadPosterRequest;
use App\Http\Resources\MediaResource;
use App\Models\Media;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/**
 * CREATOR STUDIO - hanya role "creator" (middleware role:creator di routes/api.php).
 * Setiap creator hanya melihat & mengelola konten miliknya sendiri (MediaPolicy).
 */
class MediaController extends Controller
{
    /**
     * GET /api/creator/media?search=&type=&per_page= - konten milik creator yang login.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'type' => ['nullable', Rule::in(Media::TYPES)],
            'per_page' => ['nullable', 'integer', 'between:1,100'],
        ]);

        $media = $request->user()->createdMedia()
            ->with('creator:id,name')
            ->searchTitle($filters['search'] ?? null)
            ->when($filters['type'] ?? null, fn ($q, $type) => $q->where('type', $type))
            ->latest('id')
            ->paginate($filters['per_page'] ?? 10)
            ->withQueryString();

        return MediaResource::collection($media);
    }

    /**
     * POST /api/creator/media - multipart/form-data bila menyertakan file "poster".
     */
    public function store(StoreMediaRequest $request): JsonResponse
    {
        $data = Arr::except($request->validated(), ['poster']);

        $media = DB::transaction(function () use ($request, $data) {
            $media = $request->user()->createdMedia()->create($data);

            if ($request->hasFile('poster')) {
                $media->poster_path = $request->file('poster')->store(Media::POSTER_DIR, Media::POSTER_DISK);
                $media->save();
            }

            return $media;
        });

        return MediaResource::make($media->load('creator:id,name'))
            ->response()
            ->setStatusCode(201);
    }

    /**
     * GET /api/creator/media/{media}
     */
    public function show(Media $media): MediaResource
    {
        Gate::authorize('view', $media);

        $media->load('creator:id,name')->loadCount('users');

        return MediaResource::make($media);
    }

    /**
     * PUT|PATCH /api/creator/media/{media} - JSON. Poster diganti lewat endpoint /poster.
     */
    public function update(UpdateMediaRequest $request, Media $media): MediaResource
    {
        $media->update($request->validated());

        return MediaResource::make($media->load('creator:id,name'));
    }

    /**
     * DELETE /api/creator/media/{media} - file poster ikut dihapus dari storage.
     */
    public function destroy(Media $media): JsonResponse
    {
        Gate::authorize('delete', $media);

        $media->deletePosterFile();
        $media->delete();

        return response()->json(['message' => 'Media berhasil dihapus.']);
    }

    /**
     * POST /api/creator/media/{media}/poster - unggah / ganti poster (multipart, field "poster").
     */
    public function storePoster(UploadPosterRequest $request, Media $media): MediaResource
    {
        $newPath = $request->file('poster')->store(Media::POSTER_DIR, Media::POSTER_DISK);

        $media->deletePosterFile(); // buang poster lama agar tidak jadi file yatim
        $media->poster_path = $newPath;
        $media->save();

        return MediaResource::make($media->load('creator:id,name'));
    }

    /**
     * DELETE /api/creator/media/{media}/poster
     */
    public function destroyPoster(Media $media): JsonResponse
    {
        Gate::authorize('update', $media);

        if (! $media->poster_path) {
            return response()->json(['message' => 'Media ini belum memiliki poster.'], 404);
        }

        $media->deletePosterFile();
        $media->save();

        return response()->json(['message' => 'Poster berhasil dihapus.']);
    }
}
