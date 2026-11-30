<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\BusinessController;
use App\Http\Controllers\Api\EditorController;
use App\Http\Controllers\Api\GenerationController;
use App\Http\Controllers\Api\PublishController;
use Illuminate\Support\Facades\Route;

Route::get('/public/sites/{slug}', [PublishController::class, 'publicShow']);

Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/me', [AuthController::class, 'me']);

    Route::get('/businesses', [BusinessController::class, 'index']);
    Route::post('/businesses', [BusinessController::class, 'store']);
    Route::get('/businesses/{business}', [BusinessController::class, 'show']);
    Route::put('/businesses/{business}', [BusinessController::class, 'update']);
    Route::delete('/businesses/{business}', [BusinessController::class, 'destroy']);
    Route::post('/businesses/{business}/files', [BusinessController::class, 'uploadFiles']);
    Route::post('/businesses/{business}/files/{file}/decision', [BusinessController::class, 'decideFileRelevance']);
    Route::delete('/businesses/{business}/files/{file}', [BusinessController::class, 'destroyFile']);

    Route::post('/businesses/{business}/collect', [GenerationController::class, 'collect']);
    Route::post('/businesses/{business}/generate', [GenerationController::class, 'generate']);
    Route::post('/businesses/{business}/answers', [GenerationController::class, 'answer']);

    Route::get('/businesses/{business}/website', [EditorController::class, 'show']);
    Route::put('/businesses/{business}/theme', [EditorController::class, 'updateTheme']);
    Route::post('/businesses/{business}/photos', [EditorController::class, 'replaceImage']);
    Route::post('/businesses/{business}/sections', [EditorController::class, 'storeSection']);
    Route::put('/businesses/{business}/sections/reorder', [EditorController::class, 'reorderSections']);
    Route::put('/businesses/{business}/sections/{section}', [EditorController::class, 'updateSection']);
    Route::delete('/businesses/{business}/sections/{section}', [EditorController::class, 'destroySection']);
    Route::post('/businesses/{business}/sections/{section}/regenerate', [EditorController::class, 'regenerateSection']);

    Route::post('/businesses/{business}/publish', [PublishController::class, 'store']);
});
