<?php

use App\Http\Controllers\Admin\AuthorController;
use App\Http\Controllers\Admin\FeaturedPostController;
use App\Http\Controllers\Admin\MediaLibraryController;
use App\Http\Controllers\Admin\PostController;
use App\Http\Controllers\Admin\SeriesController;
use App\Http\Controllers\Admin\TagController;
use App\Http\Controllers\Admin\WorkController;
use App\Http\Controllers\Admin\WorkImportController;
use Illuminate\Support\Facades\Route;

/**
 * throttle:revisions (RateLimitServiceProvider): cada cambio en una ficha de la comunidad es un ticket que alguien revisa.
 */

/**
 * Rutas del CRUD de Work
 */
/**
 * Varias obras desde un CSV y, después, las imágenes de lo creado (WorkImportController).
 * Antes que works/{work}: «import» e «images» no son ids.
 */
Route::prefix('works')->controller(WorkImportController::class)->name('works.')->group(function () {
    Route::post('/import/preview', 'preview')->middleware('throttle:csv')->name('import.preview');
    Route::post('/import', 'store')->middleware('throttle:revisions')->name('import');
    Route::get('/images', 'images')->name('images');
    Route::post('/images', 'saveImages')->middleware('throttle:revisions')->name('images.save');
});

Route::prefix('works')->controller(WorkController::class)->name('works.')->group(function () {
    Route::get('/create', 'create')->name('create');
    Route::post('/', 'store')->middleware('throttle:revisions')->name('store');
    // La edición se abre desde la obra: /works/{work}/edit (routes/private/panel.php, fuera del prefijo panel)
    Route::put('/{work}', 'update')->middleware('throttle:revisions')->name('update');
    Route::delete('/{work}', 'destroy')->middleware('throttle:revisions')->name('destroy');
});

/**
 * Grupo de Rutas Tags
 */
Route::prefix('tags')->controller(TagController::class)->name('tags.')->group(function () {
    Route::get('/manage', 'manage')->name('manage');
    Route::post('/', 'store')->middleware('throttle:revisions')->name('store');
    Route::put('/{tag}', 'update')->middleware('throttle:revisions')->name('update');
    Route::delete('/{tag}', 'destroy')->middleware('throttle:revisions')->name('destroy');
});

/**
 * Series y universos. El listado es una pestaña del taller (panel.workshop.series)
 */
Route::prefix('series')->controller(SeriesController::class)->name('series.')->group(function () {
    Route::get('/create', 'create')->name('create');
    Route::post('/', 'store')->middleware('throttle:revisions')->name('store');
    Route::get('/edit/{series}', 'edit')->name('edit');
    Route::put('/{series}', 'update')->middleware('throttle:revisions')->name('update');
    Route::delete('/{series}', 'destroy')->middleware('throttle:revisions')->name('destroy');
});

/**
 * Grupo de Rutas Post
 */
Route::prefix('posts')->controller(PostController::class)->name('posts.')->group(function () {
    Route::get('/create', 'create')->name('create');
    Route::post('/', 'store')->middleware('throttle:posts')->name('store');
    Route::get('/edit/{post}', 'edit')->name('edit');
    Route::put('/update/{post}', 'update')->middleware('throttle:posts')->name('update');
    Route::delete('/delete/{post}', 'destroy')->middleware('throttle:posts')->name('destroy');
    Route::put('/restore/{post}', 'restore')->withTrashed()->middleware('throttle:posts')->name('restore');
    // Destacados propios: se guarda la selección completa (límite en User::featured_quota)
    Route::put('/featured', [FeaturedPostController::class, 'update'])->middleware('throttle:posts')->name('featured.update');
});

/**
 * Grupo de Rutas Autores
 */
Route::prefix('authors')->controller(AuthorController::class)->name('authors.')->group(function () {
    Route::get('/create', 'create')->name('create');
    Route::post('/', 'store')->middleware('throttle:revisions')->name('store');
    // La edición se abre desde el autor: /authors/{author}/edit (routes/private/panel.php, fuera del prefijo panel)
    Route::put('/{author}', 'update')->middleware('throttle:revisions')->name('update');
    Route::delete('/{author}', 'destroy')->middleware('throttle:revisions')->name('destroy');
});

/**
 * Grupo de Rutas Media
 */
Route::prefix('media')->controller(MediaLibraryController::class)->name('media.')->group(function () {
    Route::get('/library', 'library')->name('library');
    Route::get('/create', 'create')->name('create');
    Route::post('/', 'store')->middleware('throttle:revisions')->name('store');
    Route::get('/edit/{media}', 'edit')->name('edit');
    Route::put('/{media}', 'update')->middleware('throttle:revisions')->name('update');
    Route::delete('/{media}', 'destroy')->middleware('throttle:revisions')->name('destroy');
});
