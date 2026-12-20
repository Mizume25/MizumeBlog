<?php

use App\Http\Controllers\Admin\MediaLibraryController;
use App\Http\Controllers\Public\HomeController;
use App\Http\Controllers\Public\EditorRequestController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Auth\GoogleController;
use App\Http\Controllers\AuthorController;
use App\Http\Controllers\PostController;
use App\Http\Controllers\Public\AboutController;
use App\Http\Controllers\Public\PostContentController;
use App\Http\Controllers\Public\WorkController;
use App\Services\TurtleService;
use Inertia\Inertia;

//Api de google - Login de Google
Route::get('/auth/google', [GoogleController::class, 'redirect']);

Route::get('/auth/google/callback', [GoogleController::class, 'callback']);




/**
 * Mascota: si la imagen existe, la sirve el servidor web y no se llega aquí. Si se ha borrado, smile.png.
 * Sin sesión ni cookies, y con caché corta por si la imagen vuelve.
 */
Route::get('/Icons/turtle/{file}', fn(string $file) => response()->file(TurtleService::path($file), ['Cache-Control' => 'public, max-age=3600']))
    ->where('file', '[a-z-]+\.(png|gif)')
    ->withoutMiddleware('web')
    ->name('turtle');

/** Cuenta suspendida: a donde lleva EnsureNotBanned (los datos del baneo viajan en la sesión) */
Route::get('/banned', function () {
    $ban = session('ban');

    return $ban
        ? Inertia::render('auth/banned', ['ban' => $ban, 'contact' => config('mail.claims')])
        : redirect()->route('main');
})->name('banned');

/** Ruta Principal al Home */
Route::get('/', [HomeController::class, 'home'])->name('main');

Route::get('/community', [AboutController::class , 'community'])->name('community');

/** Politica y Condiciones */
Route::get('/legal/{code}', [AboutController::class, 'legality'])
    ->whereIn('code', ['aviso-legal', 'cookies', 'politica-privacidad', 'terminos-condiciones', 'service-api'])
    ->name('legality.show');

// Páginas del sitio: las escribe cualquier administrador (OwnPostRequest). Versiones: quien puede escribir el post
Route::middleware('auth')->controller(PostContentController::class)->group(function () {
    Route::put('/site-pages/{post}/content', 'update')->name('site-pages.content.update');
    Route::post('/site-pages/{post}/media', 'storeMedia')->name('site-pages.media.store');
    Route::put('/site-pages/{post}/announce', 'announce')->name('site-pages.announce');
    Route::get('/posts/{post}/versions', 'versions')->name('posts.versions');
});

/** Políticas de la app: índice y lector (routes/public/policies.php) */
require __DIR__ . '/public/policies.php';


/** Rutas Publicas Entidades */
Route::get('/posts', [PostController::class, 'index'])->name('posts.index');

Route::get('/authors', [AuthorController::class, 'index'])->name('authors.index');

Route::get('/authors/{author}', [AuthorController::class, 'show'])->name('authors.show');

// Biografía del autor desde su página: cualquier editor (OwnPostRequest). Pasa por revisión
Route::middleware('auth')->prefix('/authors/{author}')->controller(AuthorController::class)->name('authors.')->group(function () {
    Route::put('/content', 'updateContent')->name('content.update');
    Route::post('/media', 'storeMedia')->name('media.store');
});



/** Rutas Works (públicas; crear/editar están en el taller: routes/private/panel.php) */
Route::get('/works', [WorkController::class, 'index'])->name('works.index');

Route::get('/works/{work}', [WorkController::class, 'show'])->name('works.show');

require __DIR__ . '/public/work.php';

/**´
 * Ruta media library
 */



// Solicitar ser editor: la página la ve cualquiera; enviar, con cuenta verificada
Route::get('forms/request', [EditorRequestController::class, 'create'])->name('forms.request');
Route::post('forms/request', [EditorRequestController::class, 'store'])
    ->middleware(['auth', 'verified', 'throttle:5,60'])
    ->name('forms.request.store');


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
require __DIR__ . '/public/claims.php';

/**
 * Rutas Privadas
 */

require __DIR__ . '/private/panel.php';
require __DIR__ . '/private/drive.php';

