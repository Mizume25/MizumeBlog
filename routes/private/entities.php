<?php

use App\Http\Controllers\Admin\AuthorController;
use App\Http\Controllers\Admin\MediaLibraryController;
use App\Http\Controllers\Admin\TagController;
use App\Http\Controllers\Admin\WorkController;
use Illuminate\Support\Facades\Route;

/**
 * Rutas del CRUD de Work
 */
Route::prefix('works')->controller(WorkController::class)->name('works.')->group(function () {
    Route::get('/create', 'create')->name('create');
    Route::post('/', 'store')->name('store');
    Route::get('/edit/{work}', 'edit')->name('edit');
    Route::put('/{work}', 'update')->name('update');
    //Route::delete('/{work}', 'destroy')->name('destroy');
});

Route::prefix('tags')->controller(TagController::class)->name('tags.')->group(function () {
    Route::get('/manage', 'manage')->name('manage');
});

Route::prefix('authors')->controller(AuthorController::class)->name('authors.')->group(function () {
    Route::get('/create', 'create')->name('create');
    Route::post('/', 'store')->name('store');
    Route::get('/edit/{author}', 'edit')->name('edit');
    Route::put('/{author}', 'update')->name('update');
});

Route::prefix('media')->controller(MediaLibraryController::class)->name('media.')->group(function () {
    Route::get('/library', 'library')->name('library');
    Route::get('/create', 'create')->name('create');
    Route::post('/', 'store')->name('store');
    Route::get('/edit/{media}', 'edit')->name('edit');
    Route::put('/{media}', 'update')->name('update');
});
