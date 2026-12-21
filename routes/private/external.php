<?php

use App\Http\Controllers\Api\AniListApiController;
use App\Http\Controllers\Api\HardCoverApiController;
use App\Http\Controllers\Api\VndbApiController;
use App\Services\External\Api\Vndb;
use Illuminate\Support\Facades\Route;

/**
 * Crear obras desde API externas. Dentro del grupo panel: solo editores y administradores.
 * throttle:external-api (RateLimitServiceProvider): cada búsqueda o elección es una llamada a un servicio ajeno.
 * Con la fuente apagada en .env responden 404 (ExternalWorkController) y la página de crear obra no enseña el botón.
 */
Route::prefix('hardcover')->controller(HardCoverApiController::class)->name('hardcover.')->group(function () {
    Route::get('/search', 'search')->middleware('throttle:external-api')->name('search');
    Route::get('/books/{book}', 'show')->whereNumber('book')->middleware('throttle:external-api')->name('show');
    Route::post('/import', 'store')->middleware(['throttle:external-api', 'throttle:revisions'])->name('import');
});

Route::prefix('anilist')->controller(AniListApiController::class)->name('anilist.')->group(function () {
    Route::get('/search', 'search')->middleware('throttle:external-api')->name('search');
    Route::get('/media/{media}', 'show')->where('media', '[1-9][0-9]{0,8}')->middleware('throttle:external-api')->name('show');
    Route::post('/import', 'store')->middleware(['throttle:external-api', 'throttle:revisions'])->name('import');
});

Route::prefix('vndb')->controller(VndbApiController::class)->name('vndb.')->group(function () {
    Route::get('/search', 'search')->middleware('throttle:external-api')->name('search');
    Route::get('/novels/{novel}', 'show')->where('novel', Vndb::ID)->middleware('throttle:external-api')->name('show');
    Route::post('/import', 'store')->middleware(['throttle:external-api', 'throttle:revisions'])->name('import');
});
