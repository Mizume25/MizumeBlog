<?php

use App\Http\Controllers\Public\ContributionDownloadController;
use App\Http\Controllers\Public\WorkPostController;

Route::middleware(['auth', 'verified', 'throttle:pdf'])->group(function () {

    Route::get('/post/{id}/pdf', [WorkPostController::class, 'pdf'])->name('post.pdf');

});

// ZIP de contribuciones: enlace firmado del correo, sin sesión (puede que la cuenta ya no exista)
Route::get('/exports/{uuid}', ContributionDownloadController::class)
    ->middleware(['signed', 'throttle:verify'])
    ->whereUuid('uuid')
    ->name('contributions.download');
