<?php

use App\Http\Controllers\Public\ReportController;
use App\Http\Controllers\Public\WorkPostController;
use Illuminate\Support\Facades\Route;

Route::prefix('/works/{work}/posts/{post}')->controller(WorkPostController::class)->name('works.posts.')->group(function () {

        Route::get('/', 'show')->name('show');

        Route::get('/comments', 'comments')->name('comments');

        Route::get('/reports', 'reports')->name('reports');

        // Reportar el post: solo usuarios verificados (moderación de la comunidad)
        Route::post('/reports', [ReportController::class, 'store'])
            ->middleware(['auth', 'verified', 'throttle:10,60'])
            ->name('reports.store');

        Route::middleware('auth')->group(function () {
            Route::put('/content', 'updateContent')->name('content.update');

            Route::post('/media', 'storeMedia')->name('media.store');
        });
    }
);
