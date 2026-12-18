<?php

use App\Http\Controllers\Api\HardCoverApiController;
use Illuminate\Support\Facades\Route;

/**
 * Crear obras desde API externas (hardcover.md). Dentro del grupo panel: solo editores y administradores.
 * throttle:external-api (bootstrap/app.php): cada búsqueda o elección es una llamada a un servicio ajeno.
 * Sin clave configurada responden 404 (HardCoverApiController) y la página de crear obra no enseña el botón.
 */
Route::prefix('hardcover')->controller(HardCoverApiController::class)->name('hardcover.')->group(function () {
    Route::get('/search', 'search')->middleware('throttle:external-api')->name('search');
    Route::get('/books/{book}', 'show')->whereNumber('book')->middleware('throttle:external-api')->name('show');
    Route::post('/import', 'store')->middleware(['throttle:external-api', 'throttle:revisions'])->name('import');
});
