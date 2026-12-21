<?php

use App\Http\Controllers\Public\ClaimController;
use Illuminate\Support\Facades\Route;

/**
 * Reclamaciones públicas (también para invitados). Solo se envían: la lista y la resolución
 * están en el backoffice (routes/private/backoffice.php).
 */
Route::prefix('claims')->controller(ClaimController::class)->name('claims.')->group(function () {

    // ?post={id}: llega con el post ya elegido (p. ej. desde la pestaña de reportes)
    Route::get('/', 'create')->name('create');

    // Cada envío puede mandar un email: límite por IP
    Route::post('/', 'store')->middleware('throttle:moderation')->name('store');

    Route::get('/verify/{token}', 'verify')->middleware('throttle:verify')->name('verify');
});
