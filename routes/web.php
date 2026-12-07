<?php

use App\Http\Controllers\Admin\MediaLibraryController;
use App\Http\Controllers\Public\HomeController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Auth\GoogleController;
use App\Http\Controllers\AuthorController;
use App\Http\Controllers\PostController;
use App\Http\Controllers\Public\AboutController;
use App\Http\Controllers\Public\WorkController;
use Inertia\Inertia;

//Api de google - Login de Google
Route::get('/auth/google', [GoogleController::class, 'redirect']);

Route::get('/auth/google/callback', [GoogleController::class, 'callback']);




/** Ruta Principal al Home */
Route::get('/', [HomeController::class, 'home'])->name('main');

Route::get('/community', [AboutController::class , 'community'])->name('community');

/** Politica y Condiciones */
Route::get('/legal/{code}', [AboutController::class, 'legality'])
    ->whereIn('code', ['aviso-legal', 'cookies', 'politica-privacidad', 'terminos-condiciones'])
    ->name('legality.show');

/** Políticas de la app: el code es el título como slug (Gestión Post → gestion-post). Cualquier slug: 404 si no existe */
Route::get('/politicas/{code}', [AboutController::class, 'policy'])
    ->where('code', '[a-z0-9]+(?:-[a-z0-9]+)*')
    ->name('policies.show');


/** Rutas Publicas Entidades */
Route::get('/posts', [PostController::class, 'index'])->name('posts.index');

Route::get('/authors', [AuthorController::class, 'index'])->name('authors.index');

Route::get('/authors/{author}', [AuthorController::class, 'show'])->name('authors.show');



/** Rutas Works (públicas; crear/editar están en el taller: routes/private/panel.php) */
Route::get('/works', [WorkController::class, 'index'])->name('works.index');

Route::get('/works/{work}', [WorkController::class, 'show'])->name('works.show');

require __DIR__ . '/public/work.php';

/**´
 * Ruta media library
 */



// Ruta de Fomrulario de peticion para convertirse en editor
Route::get('forms/request', function () {
    return Inertia::render('forms/request-role');
})->name('forms.request');


/**
 * Rutas de perfil comun
 */
require __DIR__ . '/settings.php';
require __DIR__ . '/auth.php';

/**
 * Rutas Publicas
 */

require __DIR__ . '/public/comments.php';
require __DIR__ . '/public/exports.php';

/**
 * Rutas Privadas
 */

require __DIR__ . '/private/panel.php';
