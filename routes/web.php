<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BusinessController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EditorController;
use App\Http\Controllers\GenerationController;
use App\Http\Controllers\LandingController;
use App\Http\Controllers\PrivateFileController;
use App\Http\Controllers\PublicSiteController;
use App\Http\Controllers\PublishController;
use Illuminate\Support\Facades\Route;

Route::get('/', [LandingController::class, 'index'])->name('home');
Route::get('/s/{slug}', [PublicSiteController::class, 'show'])->name('public.site');
Route::get('/sites/{slug}', [PublicSiteController::class, 'show'])->name('public.sites.show');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register']);
});

Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::get('/businesses/create', [BusinessController::class, 'create'])->name('businesses.create');
    Route::post('/businesses', [BusinessController::class, 'store'])->name('businesses.store');
    Route::get('/businesses/{business}', [BusinessController::class, 'show'])->name('businesses.show');
    Route::put('/businesses/{business}', [BusinessController::class, 'updateDetails'])->name('businesses.update');
    Route::delete('/businesses/{business}', [BusinessController::class, 'destroy'])->name('businesses.destroy');
    Route::post('/businesses/{business}/files', [BusinessController::class, 'uploadFiles'])->name('businesses.files');
    Route::post('/businesses/{business}/files/{file}/decision', [BusinessController::class, 'decideFileRelevance'])->name('businesses.files.decision');
    Route::delete('/businesses/{business}/files/{file}', [BusinessController::class, 'destroyFile'])->name('businesses.files.destroy');

    Route::post('/businesses/{business}/collect', [GenerationController::class, 'collect'])->name('businesses.collect');
    Route::post('/businesses/{business}/generate', [GenerationController::class, 'generate'])->name('businesses.generate');
    Route::post('/businesses/{business}/answers', [GenerationController::class, 'answer'])->name('businesses.answers');

    Route::get('/businesses/{business}/editor', [EditorController::class, 'show'])->name('editor.show');
    Route::get('/businesses/{business}/preview', [EditorController::class, 'preview'])->name('editor.preview');
    Route::put('/businesses/{business}/theme', [EditorController::class, 'updateTheme'])->name('editor.theme');
    Route::post('/businesses/{business}/photos', [EditorController::class, 'replaceImage'])->name('editor.photos');
    Route::get('/businesses/{business}/stock-images', [EditorController::class, 'searchStockImages'])->name('editor.stock_images.search');
    Route::post('/businesses/{business}/stock-images', [EditorController::class, 'attachStockImage'])->name('editor.stock_images.attach');
    Route::post('/businesses/{business}/sections', [EditorController::class, 'storeSection'])->name('editor.sections.store');
    Route::put('/businesses/{business}/sections/reorder', [EditorController::class, 'reorderSections'])->name('editor.sections.reorder');
    Route::put('/businesses/{business}/sections/{section}', [EditorController::class, 'updateSection'])->name('editor.sections.update');
    Route::delete('/businesses/{business}/sections/{section}', [EditorController::class, 'destroySection'])->name('editor.sections.destroy');
    Route::post('/businesses/{business}/sections/{section}/regenerate', [EditorController::class, 'regenerateSection'])->name('editor.sections.regenerate');

    Route::post('/businesses/{business}/publish', [PublishController::class, 'store'])->name('businesses.publish');
    Route::get('/files/{file}', [PrivateFileController::class, 'show'])->name('files.show');
});
