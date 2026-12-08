<?php

use App\Http\Controllers\Admin\BackofficeController;
use App\Http\Controllers\Admin\ConsentTermController;
use Illuminate\Support\Facades\Route;


Route::prefix('backoffice')->controller(BackofficeController::class)->name('backoffice')->group(function () {
    Route::get('/', 'admin');
    Route::get('/tickets', 'tickets')->name('.tickets');
    Route::get('/reports', 'reports')->name('.reports');
    Route::get('/claims', 'claims')->name('.claims');
    Route::get('/accessibility', 'accessibility')->name('.accessibility');
    Route::get('/policies', 'policies')->name('.policies');
});


Route::prefix('backoffice/consent-terms')->controller(ConsentTermController::class)->name('backoffice.consent-terms.')->group(function () {
    Route::get('/create', 'create')->name('create');
    Route::post('/', 'store')->name('store');
    Route::get('/{consentTerm}/edit', 'edit')->name('edit');
    Route::put('/{consentTerm}', 'update')->name('update');
    Route::delete('/{consentTerm}', 'destroy')->name('destroy');
});
