<?php

use App\Http\Controllers\Admin\ReviewController;
use App\Http\Controllers\ReviewRequestController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->group(function () {
    Route::get('/requests', [ReviewRequestController::class, 'index'])->name('reviews.index');
    Route::get('/requests/create', [ReviewRequestController::class, 'create'])->name('reviews.create');
    Route::post('/requests', [ReviewRequestController::class, 'store'])->middleware('throttle:review-submissions')->name('reviews.store');
    Route::get('/requests/{review}', [ReviewRequestController::class, 'show'])->whereNumber('review')->name('reviews.show');
});
Route::middleware(['auth', 'can:access-admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/reviews', [ReviewController::class, 'index'])->name('reviews.index');
    Route::get('/reviews/{review}', [ReviewController::class, 'show'])->whereNumber('review')->name('reviews.show');
    Route::put('/reviews/{review}', [ReviewController::class, 'update'])->whereNumber('review')->middleware('throttle:review-responses')->name('reviews.update');
});
