<?php


use App\Http\Controllers\Settings\EditorRoleController;
use App\Http\Controllers\Settings\PasswordController;
use App\Http\Controllers\Settings\ProfileController;
use App\Http\Controllers\Settings\StrikeController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->group(function () {
    Route::redirect('settings', 'settings/profile');

    Route::get('settings/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('settings/profile', [ProfileController::class, 'update'])->middleware('throttle:account')->name('profile.update');
    Route::delete('settings/profile', [ProfileController::class, 'destroy'])->middleware('throttle:account')->name('profile.destroy');

    // Dejar de ser editor: directo, sin solicitud
    Route::delete('settings/editor-role', [EditorRoleController::class, 'destroy'])->middleware('throttle:account')->name('settings.editor-role.destroy');

    Route::get('settings/password', [PasswordController::class, 'edit'])->name('password.edit');
    Route::put('settings/password', [PasswordController::class, 'update'])->middleware('throttle:account')->name('password.update');

    Route::get('settings/strikes', [StrikeController::class, 'index'])->name('strikes.index');

    Route::get('settings/history', [ProfileController::class, 'history'])->name('history');

    //Route::get('settings/appearance', [ProfileController::class , 'appearance'])->name('appearance');
    
   
});
