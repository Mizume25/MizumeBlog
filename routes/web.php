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

/**
 * Rutas Restringidas par ausuarios verificados
 */
Route::middleware(['auth', 'verified' , 'throttle:comments'])->group(function () {

    //Funciones de contenido - Crear Comentario 
    //Route::post('/comentarios', [ComentController::class, 'store'])->name('comments.store');

    //Funciones de contenido - Eliminar Comentario 
    //Route::delete('/comentarios/{id}', [ComentController::class, 'destroy'])->name('comments.destroy');


    // Eliminar comentarios de un post realtivos  a un usuario
    //Route::delete('/comentarios/post/{post_id}', [ComentController::class, 'destroyByPost'])->name('comments.destroyByPost');


    //Eliminar todos los comentarios de un usuario
    //Route::delete('/comentarios', [ComentController::class, 'deleteAll'])->name('comments.deleteAll');

    /** Exportacion PDF */
    //Route::get('/post/{id}/pdf', [HomeController::class, 'pdf'])->name('post.pdf');

});

/**
 * Rutas Restringidas para Admin
 */
Route::middleware(['auth', 'admin'])->group(function () {

    /** Views */

    /** Panel Princiap */
    //Route::get('post/MizumeAdmin', [AdminController::class, 'panel'])->name('post.panel');

    /** Vista de edición */
    //Route::get('post/edit/{id}', [AdminController::class, 'edit'])->name('post.edit');


    //Route::get('post/create', [AdminController::class, 'create'])->name('post.create');


    /** Funciones */


    /** Function de Borrado */
    //Route::delete('post/{id}', [AdminController::class, 'destroy'])->name('post.destroy');


    /** Funcion de borrador */
    //Route::match('put', 'post/edit/{id}', [AdminController::class, 'update'])->name('post.update');


    /** Crear un post */
    //Route::post('post/store', [AdminController::class, 'store'])->name('post.store');


    /** Crear Backup */
    //Route::get('post/backup', [AdminController::class, 'backup'])->name('post.backup');

    
    /** Rutas Artworks */

    /*** Crear Artwork */
    //Route::get('artwork/create', [ArtworkController::class, 'create'])->name('artwork.create');
    
    /** Listar Artworks */
    //Route::get('artwork/index', [ArtworkController::class, 'index'])->name('artwork.index');

    /** Editar Artworks */
    //Route::get('artwork/edit/{id}', [ArtworkController::class, 'edit'])->name('artwork.edit');

    

    /** Actualizar Artwork*/
    //Route::put('artwork/update/{id}', [ArtworkController::class, 'update'])->name('artwork.update');

    /** Crear un Artwork */
    //Route::post('artwork/store', [ArtworkController::class, 'store'])->name('artwork.store');


    /** Borrar un Artwork Completo */
    //Route::delete('artwork/{id}', [ArtworkController::class, 'destroy'])->name('artwork.destroy');

    /** Borrar una imagen especifica de Artwork */
    //Route::delete('artwork/{artworkId}/img/{imageId}', [ArtworkController::class , 'remove'])->name('artwork.remove');

    /** Actualizar una imagen especifica de Artwork */
    //Route::put('artwork/{artworkId}/img/{ImageId}', [ArtworkController::class, 'updateAlt'])->name('artwork.updateAlt');
    

});



// GUEST - ADMIN - USER - RUTAS ANTIGUAS

//Renderizamos dashboard - Redirreccion inicial
//Route::get('/', [HomeController::class, 'index'])->name('home');

//Renderizamos ruta dashboard - Redireccion general 
//Route::get('dashboard', [HomeController::class, 'index'])->name('dashboard');

//Renderizamos post - Renderizacion general
//Route::get('post/show/{id}', [HomeController::class, 'show'])->name('post.show');


//Api de google - Login de Google
Route::get('/auth/google', [GoogleController::class, 'redirect']);

Route::get('/auth/google/callback', [GoogleController::class, 'callback']);

//Ruta para ir al archivador
//Route::get('post/archivador', [HomeController::class, 'archivador'])->name('post.archivador');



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
