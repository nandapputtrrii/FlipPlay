<?php

namespace App\Http\Controllers;

use App\Http\Requests\AddToCollectionRequest;
use App\Http\Resources\MediaResource;
use App\Models\Media;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class UserCollectionController extends Controller
{
    // Setiap aksi memanggil Gate::authorize('manageCollection', $user): koleksi hanya untuk pemiliknya.

    public function index(Request $request, User $user): AnonymousResourceCollection
    {
        Gate::authorize('manageCollection', $user);

        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
        ]);

        $media = $user->collection()
            ->searchTitle($filters['search'] ?? null)
            ->orderByDesc('media_user.created_at')
            ->paginate(10)
            ->withQueryString();

        return MediaResource::collection($media);
    }

    public function store(AddToCollectionRequest $request, User $user): JsonResponse
    {
        Gate::authorize('manageCollection', $user);

        $mediaId = (int) $request->validated('media_id');

        if ($user->collection()->wherePivot('media_id', $mediaId)->exists()) {
            return $this->alreadyInCollection();
        }

        try {
            $user->collection()->attach($mediaId);
        } catch (UniqueConstraintViolationException) {
            return $this->alreadyInCollection();
        }

        $media = $user->collection()->wherePivot('media_id', $mediaId)->firstOrFail();

        return MediaResource::make($media)
            ->additional(['message' => 'Media berhasil ditambahkan ke koleksi.'])
            ->response()
            ->setStatusCode(201);
    }

    public function destroy(User $user, Media $media): JsonResponse
    {
        Gate::authorize('manageCollection', $user);

        if (! $user->collection()->wherePivot('media_id', $media->getKey())->exists()) {
            return response()->json([
                'message' => 'Media tidak ada di koleksi pengguna ini.',
            ], 404);
        }

        $user->collection()->detach($media->getKey());

        return response()->json(['message' => 'Media berhasil dihapus dari koleksi.']);
    }

    private function alreadyInCollection(): JsonResponse
    {
        return response()->json([
            'message' => 'Media sudah ada di koleksi pengguna ini.',
        ], 409);
    }
}
