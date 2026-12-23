<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\MediaController;
use App\Http\Controllers\Api\UserCollectionController;
use App\Http\Controllers\Api\UserController;
use Illuminate\Support\Facades\Route;

Route::prefix('auth')->group(function () {
    Route::post('register', [AuthController::class, 'register']);
    Route::post('login', [AuthController::class, 'login']);

    Route::middleware('auth:api')->group(function () {
        Route::get('me', [AuthController::class, 'me']);
        Route::post('logout', [AuthController::class, 'logout']);
    });
});

// Route publik: melihat daftar dan detail media.
Route::apiResource('media', MediaController::class)
    ->only(['index', 'show'])
    ->parameters(['media' => 'media']);

// Route di bawah ini membutuhkan token JWT.
Route::middleware('auth:api')->group(function () {
    // Operasi pengelolaan konten: hanya creator.
    Route::middleware('role:creator')->group(function () {
        Route::apiResource('media', MediaController::class)
            ->except(['index', 'show'])
            ->parameters(['media' => 'media']);

        Route::prefix('creator/studio')->group(function () {
            Route::apiResource('media', MediaController::class)
                ->parameters(['media' => 'media']);
        });
    });

    // Endpoint pengguna/koleksi: perlu login.
    Route::apiResource('users', UserController::class)
        ->only(['index', 'show']);

    Route::get('users/{user}/collection', [UserCollectionController::class, 'index']);
    Route::post('users/{user}/collection', [UserCollectionController::class, 'store']);
    Route::delete('users/{user}/collection/{media}', [UserCollectionController::class, 'destroy']);
});
