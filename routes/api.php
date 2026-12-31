<?php

declare(strict_types=1);

use App\Http\Controllers\AnnouncementController;
use App\Http\Controllers\FeedController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->name('api.v1.')->group(function () {
    Route::get('/feed', [FeedController::class, 'index'])->name('feed.index');
    Route::get('/feed/{kode}', [FeedController::class, 'show'])->name('feed.show');
    Route::get('/announcements', [AnnouncementController::class, 'publicIndex'])->name('announcements.index');
});
