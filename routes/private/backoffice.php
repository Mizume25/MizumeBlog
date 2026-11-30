<?php

use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'role:admin'])->prefix('backoffice')->name('backoffice.')->group(function () {
    
});