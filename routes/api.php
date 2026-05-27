<?php

use App\Http\Controllers\V1\AlbumController;
use App\Http\Controllers\V1\AuthController;
use App\Http\Controllers\V1\ImageManipulationController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::post('register', [AuthController::class, 'register']);
    Route::post('login',    [AuthController::class, 'login']);

    Route::middleware('auth:sanctum')->group(function () {
        Route::post('logout', [AuthController::class, 'logout']);

        Route::apiResource('album', AlbumController::class);
        Route::get('image',                          [ImageManipulationController::class, 'index']);
        Route::get('image/by-album/{album}',         [ImageManipulationController::class, 'getByAlbum']);
        Route::post('image/resize',                  [ImageManipulationController::class, 'resize']);
        Route::delete('image/{image}',               [ImageManipulationController::class, 'destroy']);
    });
});
