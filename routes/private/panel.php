<?php

use App\Http\Controllers\Admin\PanelController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'role:editor'])->prefix('panel')->name('panel.')->group(function () {
   
    Route::prefix('workshop')->controller(PanelController::class)->name('workshop')->group(function () {
        Route::get('/', 'workshop');
        Route::get('/posts', 'posts')->name('.posts');
        Route::get('/reports', 'reports')->name('.reports');
        Route::get('/requests', 'requests')->name('.requests');
        Route::get('/media', 'media')->name('.media');
    });

    // Editores
     require __DIR__ . '/entities.php';

    // Crear obras desde API externas (Hardcover)
    require __DIR__ . '/external.php';

    /** Funciones exclusivas de administradores: /panel/backoffice */
    Route::middleware('role:admin')->group(function () {
        require __DIR__ . '/backoffice.php';
    });
});