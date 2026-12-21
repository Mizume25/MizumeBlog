<?php

use App\Http\Controllers\Public\PolicyController;
use Illuminate\Support\Facades\Route;

/** Políticas de la app: índice público y lector por code */
Route::get('/politicas', [PolicyController::class, 'index'])->middleware('throttle:search')->name('policies.index');

/** El code es el título como slug (Gestión Post → gestion-post). Cualquier slug: 404 si no existe */
Route::get('/politicas/{code}', [PolicyController::class, 'show'])
    ->where('code', '[a-z0-9]+(?:-[a-z0-9]+)*')
    ->name('policies.show');
