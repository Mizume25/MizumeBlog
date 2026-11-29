<?php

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
