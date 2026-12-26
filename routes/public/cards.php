<?php

use App\Http\Controllers\Public\ShareCardController;
use App\Support\ShareCard;
use Illuminate\Support\Facades\Route;

/** Cards de 1200 × 630 para las redes. Se dibujan una vez y quedan guardadas (ShareCardService) */
Route::controller(ShareCardController::class)->prefix('/cards')->name('cards.')->group(function () {

    Route::get('/site/{locale}.jpg', 'site')
        ->whereIn('locale', config('app.available_locales'))
        ->name('site');

    Route::get('/{type}/{id}/{locale}.jpg', 'show')
        ->whereIn('type', ShareCard::TYPES)
        ->whereNumber('id')
        ->whereIn('locale', config('app.available_locales'))
        ->name('show');
});
