<?php

/**
 * TEMPORAL: ver la interfaz de pages/auth sin sesión ni enlace del email.
 * Solo se carga con APP_ENV=local (routes/web.php). Para quitarlo: borrar este archivo y su require.
 *
 * /preview/auth/verify-email           /preview/auth/verify-email?status=verification-link-sent
 * /preview/auth/reset-password         /preview/auth/confirm-password
 */

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/preview/auth/{view}', fn (Request $request, string $view) => Inertia::render("auth/{$view}", [
    'status' => $request->query('status'),
    'token'  => 'preview',
    'email'  => 'email@example.com',
]))->whereIn('view', ['verify-email', 'reset-password', 'confirm-password']);
