<?php

use App\Http\Controllers\Admin\AccessibilityReviewController;
use App\Http\Controllers\Admin\BackofficeController;
use App\Http\Controllers\Admin\BackupController;
use App\Http\Controllers\Admin\ClaimController;
use App\Http\Controllers\Admin\ConsentTermController;
use App\Http\Controllers\Admin\EditorRequestController;
use App\Http\Controllers\Admin\EntityRevisionController;
use App\Http\Controllers\Admin\PostController;
use App\Http\Controllers\Admin\PostModerationController;
use App\Http\Controllers\Admin\HomeWorkController;
use App\Http\Controllers\Admin\QuoteController;
use App\Http\Controllers\Admin\ScheduleController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\UserController;
use Illuminate\Support\Facades\Route;


Route::prefix('backoffice')->controller(BackofficeController::class)->name('backoffice')->group(function () {
    Route::get('/', 'admin');
    Route::get('/tickets', 'tickets')->name('.tickets');
    Route::get('/reports', 'reports')->name('.reports');
    Route::get('/claims', 'claims')->name('.claims');
    Route::get('/requests', 'requests')->name('.requests');
    Route::get('/accessibility', 'accessibility')->name('.accessibility');
    Route::get('/policies', 'policies')->name('.policies');
});


/**
 * Home (pestaña admin): guardado manual de los destacados y su modo automático
 */
Route::put('backoffice/home-works', [HomeWorkController::class, 'update'])->name('backoffice.home-works.update');
Route::put('backoffice/schedule/home-works', [ScheduleController::class, 'homeWorks'])->name('backoffice.schedule.home-works');

/**
 * Usuarios (pestaña admin): rol, cupo de destacados, baneos y borrado de cuentas
 */
Route::put('backoffice/users/{user}', [UserController::class, 'update'])->name('backoffice.users.update');
Route::put('backoffice/users/{user}/ban', [UserController::class, 'ban'])->name('backoffice.users.ban');
Route::delete('backoffice/users/{user}/ban', [UserController::class, 'unban'])->name('backoffice.users.unban');
Route::delete('backoffice/users/{user}', [UserController::class, 'destroy'])->name('backoffice.users.destroy');

/**
 * Solicitudes de editor: la lista es la pestaña backoffice.requests, y se resuelven en ella
 */
Route::put('backoffice/requests/{editorRequest}', [EditorRequestController::class, 'resolve'])->name('backoffice.requests.resolve');

/**
 * Políticas: la lista es la pestaña backoffice.policies. Editar, borrar y restaurar van por panel.posts.*
 */
Route::get('backoffice/policies/create', [PostController::class, 'createPolicy'])->name('backoffice.policies.create');
Route::post('backoffice/policies', [PostController::class, 'storePolicy'])->name('backoffice.policies.store');

/**
 * Retirar un artículo de obra sin mandarlo a la papelera (su autor no puede recuperarlo) y volver a mostrarlo
 */
Route::prefix('backoffice/posts/{post}')->controller(PostModerationController::class)->name('backoffice.posts.')->group(function () {
    Route::put('/withdraw', 'withdraw')->name('withdraw');
    Route::put('/republish', 'republish')->name('republish');
});

/**
 * Citas: se gestionan en un diálogo de la pestaña admin (la lista es su prop opcional `quotes`)
 */
Route::prefix('backoffice/quotes')->controller(QuoteController::class)->name('backoffice.quotes.')->group(function () {
    Route::post('/', 'store')->name('store');
    Route::put('/{quote}', 'update')->name('update');
    Route::delete('/{quote}', 'destroy')->name('destroy');
});

Route::prefix('backoffice/consent-terms')->controller(ConsentTermController::class)->name('backoffice.consent-terms.')->group(function () {
    Route::get('/create', 'create')->name('create');
    Route::post('/', 'store')->name('store');
    Route::get('/{consentTerm}/edit', 'edit')->name('edit');
    Route::put('/{consentTerm}', 'update')->name('update');
    Route::delete('/{consentTerm}', 'destroy')->name('destroy');
});

/**
 * Claims: la lista es la pestaña backoffice.claims; aquí su ficha y su resolución (no se editan ni se reabren)
 */
Route::prefix('backoffice/claims')->controller(ClaimController::class)->name('backoffice.claims.')->group(function () {
    Route::get('/{claim}', 'show')->name('show');
    Route::put('/{claim}/approve', 'approve')->name('approve');
    Route::put('/{claim}/reject', 'reject')->name('reject');
});

/**
 * Reportes: la lista es la pestaña backoffice.reports; aquí su ficha y su cierre (no se editan ni se reabren)
 */
Route::prefix('backoffice/reports')->controller(ReportController::class)->name('backoffice.reports.')->group(function () {
    Route::get('/{report}', 'show')->name('show');
    Route::put('/{report}/resolve', 'resolve')->name('resolve');
    Route::put('/{report}/reject', 'reject')->name('reject');
});

/**
 * Accesibilidad multilenguaje: el aviso del día se lista en la pestaña backoffice.accessibility; aquí se cierra
 */
Route::put('backoffice/accessibility/reviews/{review}/resolve', [AccessibilityReviewController::class, 'resolve'])
    ->name('backoffice.accessibility.resolve');
// Revisar ahora (accessibility:translations): recorre toda la base, así que con su propio límite
Route::post('backoffice/accessibility/audit', [AccessibilityReviewController::class, 'audit'])
    ->middleware('throttle:6,1')
    ->name('backoffice.accessibility.audit');

/**
 * Copia de seguridad (spatie/laravel-backup: base + storage/app en un zip). Pestaña admin
 */
Route::post('backoffice/backups', [BackupController::class, 'store'])
    ->middleware('throttle:3,1')
    ->name('backoffice.backups.store');

/**
 * Tickets: la lista es la pestaña backoffice.tickets; aquí su ficha, aceptarlo y restaurar lo borrado
 */
Route::prefix('backoffice/tickets')->controller(EntityRevisionController::class)->name('backoffice.tickets.')->group(function () {
    // Importación por CSV: un solo ticket para todas sus obras
    Route::get('/imports/{batch}', 'batch')->whereUuid('batch')->name('batch');
    Route::put('/imports/{batch}/approve', 'approveBatch')->whereUuid('batch')->name('batch.approve');
    Route::get('/{revision}', 'show')->name('show');
    Route::put('/{revision}/approve', 'approve')->name('approve');
    Route::put('/{revision}/restore', 'restore')->name('restore');
});
