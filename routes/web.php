<?php

use App\Http\Controllers\GenerationController;
use App\Http\Controllers\GenerationHistoryController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'Welcome')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    // Route::inertia('dashboard', 'Dashboard')->name('dashboard');
    Route::get('dashboard', function () {
        return redirect()->route('generations.index');
    })->name('dashboard');
});

Route::get('/generations/{uuid}/status',
    [GenerationController::class, 'status']
)->name('generations.status');

Route::middleware('auth')->group(function () {

    Route::post('/generations/check-duplicate', [GenerationController::class, 'duplicate'])
        ->name('generations.duplicate');

    Route::get('/generations', [GenerationHistoryController::class, 'index'])
        ->name('generations.index');

    Route::get('/generations/create', [GenerationController::class, 'index'])
        ->name('generations.create');

    Route::post('/generations', [GenerationController::class, 'store'])
        ->name('generations.store');

    // Price estimation
    Route::get('/generations/estimate', [GenerationController::class, 'estimate']);
});

require __DIR__.'/settings.php';
