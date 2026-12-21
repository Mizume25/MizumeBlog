<?php

use App\Http\Controllers\Drive\DriveController;
use Illuminate\Support\Facades\Route;

/**
 * Google Drive de editores y administradores: conexión y copia de sus posts (la página está en la configuración de la cuenta).
 * Quien no publica no tiene nada que guardar ni subir.
 */
Route::middleware(['auth', 'verified', 'role:editor'])->controller(DriveController::class)->name('drive.')->group(function () {
    Route::get('/settings/drive', 'show')->name('show');

    Route::get('/drive/connect', 'connect')->middleware('throttle:drive')->name('connect');
    Route::get('/drive/callback', 'callback')->middleware('throttle:drive')->name('callback');
    Route::delete('/drive/connection', 'destroy')->middleware('throttle:drive')->name('destroy');

    Route::post('/drive/backup', 'backup')->middleware('throttle:drive')->name('backup');
    Route::get('/drive/picker', 'picker')->middleware('throttle:drive-picker')->name('picker');
    Route::post('/drive/image', 'image')->middleware('throttle:drive-picker')->name('image');
});
