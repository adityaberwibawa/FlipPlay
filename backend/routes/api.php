<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\MediaController;
use App\Http\Controllers\Api\UserCollectionController;
use App\Http\Controllers\Api\UserController;
use App\Http\Controllers\Api\UserHistoryController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return response()->json([
        'name' => config('app.name'),
        'version' => '1.1.0',
        'description' => 'REST API katalog media FlipPlay dengan JWT, role, dan unggah cover.',
        'endpoints' => [
            'public' => [
                'media' => url('/api/media'),
                'users' => url('/api/users'),
            ],
            'auth' => [
                'register' => url('/api/auth/register'),
                'login' => url('/api/auth/login'),
                'logout' => url('/api/auth/logout'),
                'me' => url('/api/auth/me'),
            ],
            'collection' => url('/api/users/{user}/collection'),
            'history' => url('/api/users/{user}/history'),
        ],
    ]);
})->name('api.info');

// Public: katalog dan profil pengguna.
Route::get('media', [MediaController::class, 'index'])->name('media.index');
Route::get('media/{media}', [MediaController::class, 'show'])->name('media.show');

Route::get('users', [UserController::class, 'index'])->name('users.index');
Route::get('users/{user}', [UserController::class, 'show'])->name('users.show');
Route::get('users/{user}/collection', [UserCollectionController::class, 'index'])->name('users.collection.index');

// Autentikasi publik.
Route::post('auth/register', [AuthController::class, 'register'])
    ->middleware('throttle:20,1')
    ->name('auth.register');

Route::post('auth/login', [AuthController::class, 'login'])
    ->middleware('throttle:20,1')
    ->name('auth.login');

// Route yang membutuhkan Bearer token.
Route::middleware('auth:api')->group(function () {
    Route::get('auth/me', [AuthController::class, 'me'])->name('auth.me');
    Route::post('auth/logout', [AuthController::class, 'logout'])->name('auth.logout');

    // Perubahan koleksi hanya untuk pemilik koleksi.
    Route::post('users/{user}/collection', [UserCollectionController::class, 'store'])
        ->name('users.collection.store');
    Route::delete('users/{user}/collection/{media}', [UserCollectionController::class, 'destroy'])
        ->name('users.collection.destroy');

    // Riwayat kunjungan pribadi: hanya pemilik yang boleh melihat dan menghapus.
    Route::get('users/{user}/history', [UserHistoryController::class, 'index'])
        ->name('users.history.index');
    Route::post('users/{user}/history', [UserHistoryController::class, 'store'])
        ->middleware('throttle:60,1')
        ->name('users.history.store');
    Route::delete('users/{user}/history/{media}', [UserHistoryController::class, 'destroy'])
        ->name('users.history.destroy');
    Route::delete('users/{user}/history', [UserHistoryController::class, 'clear'])
        ->name('users.history.clear');

    // Creator Studio: CRUD konten dan cover, hanya role creator.
    Route::middleware('role:creator')->group(function () {
        Route::post('media', [MediaController::class, 'store'])->name('media.store');
        Route::match(['put', 'patch'], 'media/{media}', [MediaController::class, 'update'])->name('media.update');
        Route::delete('media/{media}', [MediaController::class, 'destroy'])->name('media.destroy');
        Route::post('media/{media}/cover', [MediaController::class, 'uploadCover'])->name('media.cover.store');
        Route::delete('media/{media}/cover', [MediaController::class, 'destroyCover'])->name('media.cover.destroy');
    });
});
