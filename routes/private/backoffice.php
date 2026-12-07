<?php

use App\Http\Controllers\Admin\BackofficeController;
use App\Http\Controllers\Admin\ConsentTermController;
use Illuminate\Support\Facades\Route;

/**
 * Backoffice de administradores. Se carga dentro del grupo role:admin de panel.php,
 * así que hereda auth + prefijo /panel + nombre panel.
 *
 * /panel/backoffice           → administración (panel/backoffice/admin)
 * /panel/backoffice/tickets   → tickets        (panel/backoffice/tickets)
 * /panel/backoffice/reports   → reportes       (panel/backoffice/reports)
 * /panel/backoffice/claims    → claims         (panel/backoffice/claims)
 * /panel/backoffice/accessibility → accesibilidad web (panel/backoffice/accessibility)
 * /panel/backoffice/policies      → políticas         (panel/backoffice/policies)
 *
 * Todas comparten el layout persistente BackofficeLayout en el frontend.
 */
Route::prefix('backoffice')->controller(BackofficeController::class)->name('backoffice')->group(function () {
    Route::get('/', 'admin');
    Route::get('/tickets', 'tickets')->name('.tickets');
    Route::get('/reports', 'reports')->name('.reports');
    Route::get('/claims', 'claims')->name('.claims');
    Route::get('/accessibility', 'accessibility')->name('.accessibility');
    Route::get('/policies', 'policies')->name('.policies');
});

/**
 * Términos y condiciones de uso (consent_terms). La lista va en Accesibilidad web.
 * /panel/backoffice/consent-terms/... → panel.backoffice.consent-terms.*
 */
Route::prefix('backoffice/consent-terms')->controller(ConsentTermController::class)->name('backoffice.consent-terms.')->group(function () {
    Route::get('/create', 'create')->name('create');
    Route::post('/', 'store')->name('store');
    Route::get('/{consentTerm}/edit', 'edit')->name('edit');
    Route::put('/{consentTerm}', 'update')->name('update');
    Route::delete('/{consentTerm}', 'destroy')->name('destroy');
});
