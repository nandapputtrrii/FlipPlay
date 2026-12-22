<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\Creator\MediaController as CreatorMediaController;
use App\Http\Controllers\MediaController;
use App\Http\Controllers\UserCollectionController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| PUBLIC ROUTES - tanpa token
|--------------------------------------------------------------------------
*/
Route::middleware('throttle:auth')->group(function () {
    Route::post('register', [AuthController::class, 'register'])->name('auth.register');
    Route::post('login', [AuthController::class, 'login'])->name('auth.login');
});

// Katalog media: siapa pun boleh melihat (hanya baca).
Route::get('media', [MediaController::class, 'index'])->name('media.index');
Route::get('media/{media}', [MediaController::class, 'show'])->name('media.show');

/*
|--------------------------------------------------------------------------
| PROTECTED ROUTES - wajib "Authorization: Bearer <token>" (auth.jwt)
|--------------------------------------------------------------------------
*/
Route::middleware('auth.jwt')->group(function () {

    Route::get('me', [AuthController::class, 'me'])->name('auth.me');
    Route::post('logout', [AuthController::class, 'logout'])->name('auth.logout');

    // Untuk semua role yang sudah login.
    Route::get('users', [UserController::class, 'index'])->name('users.index');
    Route::get('users/{user}', [UserController::class, 'show'])->name('users.show');

    // Koleksi pribadi: hanya pemilik koleksi (dicek UserPolicy).
    Route::get('users/{user}/collection', [UserCollectionController::class, 'index'])
        ->name('users.collection.index');
    Route::post('users/{user}/collection', [UserCollectionController::class, 'store'])
        ->name('users.collection.store');
    Route::delete('users/{user}/collection/{media}', [UserCollectionController::class, 'destroy'])
        ->name('users.collection.destroy');

    /*
    |----------------------------------------------------------------------
    | CREATOR STUDIO - hanya role "creator" (authorization)
    |----------------------------------------------------------------------
    */
    Route::middleware('role:creator')->prefix('creator')->name('creator.')->group(function () {
        Route::apiResource('media', CreatorMediaController::class)
            ->parameters(['media' => 'media']);

        Route::post('media/{media}/poster', [CreatorMediaController::class, 'storePoster'])
            ->name('media.poster.store');
        Route::delete('media/{media}/poster', [CreatorMediaController::class, 'destroyPoster'])
            ->name('media.poster.destroy');
    });
});
