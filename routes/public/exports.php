<?php

use App\Http\Controllers\Public\WorkPostController;

Route::middleware(['auth', 'verified', 'throttle:pdf'])->group(function () {

    Route::get('/post/{id}/pdf', [WorkPostController::class, 'pdf'])->name('post.pdf');

});
