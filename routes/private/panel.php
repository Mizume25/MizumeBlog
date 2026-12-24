<?php

use App\Http\Controllers\Admin\AuthorController;
use App\Http\Controllers\Admin\PanelController;
use App\Http\Controllers\Admin\WorkController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'role:editor'])->prefix('panel')->name('panel.')->group(function () {
   
    Route::prefix('workshop')->controller(PanelController::class)->name('workshop')->group(function () {
        Route::get('/', 'workshop');
        Route::get('/posts', 'posts')->name('.posts');
        Route::get('/reports', 'reports')->name('.reports');
        Route::put('/reports/{report}/done', 'reportDone')->middleware('throttle:posts')->name('.reports.done');
        Route::get('/media', 'media')->name('.media');
        Route::get('/series', 'series')->name('.series');
    });

    // Editores
     require __DIR__ . '/entities.php';

    // Crear obras desde API externas (Hardcover)
    require __DIR__ . '/external.php';

    /** Funciones exclusivas de administradores: /panel/backoffice */
    Route::middleware(['role:admin', 'throttle:backoffice'])->group(function () {
        require __DIR__ . '/backoffice.php';
    });
});

/**
 * Editar una obra o un autor: se llega desde su página pública (/works, /authors), así que la URL cuelga
 * de ella y no de /panel. Mismos nombres (panel.works.edit, panel.authors.edit), controladores y permisos que el taller.
 */
Route::middleware(['auth', 'role:editor'])->name('panel.')->group(function () {
    Route::get('/works/{work}/edit', [WorkController::class, 'edit'])->name('works.edit');
    Route::get('/authors/{author}/edit', [AuthorController::class, 'edit'])->name('authors.edit');
});