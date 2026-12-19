<?php

use App\Http\Controllers\Drive\DriveController;
use Illuminate\Support\Facades\Route;

/**
 * Google Drive de editores y administradores: conexión y copia de sus posts (la página está en la configuración de la cuenta).
 * Quien no publica no tiene nada que guardar ni subir.
 */
Route::middleware(['auth', 'verified', 'role:editor'])->controller(DriveController::class)->name('drive.')->group(function () {
    Route::get('/settings/drive', 'show')->name('show');

    Route::get('/drive/connect', 'connect')->middleware('throttle:10,1')->name('connect');
    Route::get('/drive/callback', 'callback')->middleware('throttle:10,1')->name('callback');
    Route::delete('/drive/connection', 'destroy')->name('destroy');

    Route::post('/drive/backup', 'backup')->middleware('throttle:10,1')->name('backup');
    Route::get('/drive/picker', 'picker')->middleware('throttle:30,1')->name('picker');
    Route::post('/drive/image', 'image')->middleware('throttle:30,1')->name('image');
});
