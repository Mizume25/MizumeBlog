<?php

use App\Http\Middleware\EnsureNotBanned;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\SetLocale;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Http\Request;
use App\Services\StrikeService;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        commands: __DIR__ . '/../routes/console.php',
        api: __DIR__ . '/../routes/api.php',
        health: '/up',
    )
    ->booting(function () {
        RateLimiter::for('login', function (Request $request) {
            return Limit::perMinute(5)->by($request->ip());
        });

        // Crear, editar y borrar fichas e imágenes de la comunidad: cada cambio es un ticket que alguien revisa.
        // Los envíos con errores de validación no cuentan. Los administradores, sin límite.
        RateLimiter::for('revisions', function (Request $request) {
            $user = $request->user();

            return $user?->isAdmin()
                ? Limit::none()
                : Limit::perHour(20)->by($user?->id ?: $request->ip())->after(fn() => ! session()->has('errors'));
        });

        // Buscar y elegir en una API externa (Hardcover): por usuario, también los administradores (hardcover.md, punto 5)
        RateLimiter::for('external-api', function (Request $request) {
            return Limit::perMinute(20)->by($request->user()?->id ?: $request->ip());
        });

        RateLimiter::for('comments', function (Request $request) {
            return Limit::perMinute(10)->by($request->user()?->id ?: $request->ip());
        });
    })
    ->withMiddleware(function (Middleware $middleware) {
        // 1. Redirección para usuarios no autenticados
        $middleware->redirectGuestsTo(fn() => route('login'));

        // 2. Definición de alias para middlewares personalizados
        $middleware->alias([
            'admin' => \App\Http\Middleware\AdminMiddleware::class,
            'verified' => \Illuminate\Auth\Middleware\EnsureEmailIsVerified::class,
            'role'     => \App\Http\Middleware\RoleMiddleware::class,
        ]);

        // 3. Middlewares para el grupo 'web'
        //    SetLocale va antes de Inertia para que los props compartidos ya salgan traducidos
        $middleware->web(append: [
            SetLocale::class,
            HandleInertiaRequests::class,
            EnsureNotBanned::class,
            AddLinkHeadersForPreloadedAssets::class,
        ]);

        // 4. Trata las peticiones a /api/* como stateful cuando vienen del propio SPA,
        //    para que Sanctum acepte la cookie de sesión en vez de exigir un token.
        $middleware->statefulApi();

        // 5. La cookie 'lang' la escribe el cliente en texto plano, no se cifra
        $middleware->encryptCookies(except: ['lang']);

    })
    ->withExceptions(function (Exceptions $exceptions) {
        // Si el formulario falla, la fecha de nacimiento no se queda en la sesión
        $exceptions->dontFlash(['birth_date']);

        $exceptions->respond(function (Response $response, Throwable $exceptions, Request $request) {
            // Faltas automáticas: exceso de peticiones y accesos sin permiso. No cambia la respuesta
            if (in_array($response->getStatusCode(), [403, 429], true)) {
                app(StrikeService::class)->blockedRequest($request, $exceptions, $response->getStatusCode());
            }

            if (!app()->environment(['local', 'testing']) && in_array($response->getStatusCode(), [403, 404, 419, 429, 500, 503])) {
                return Inertia::render('Error', ['status' => $response->getStatusCode()])
                    ->toResponse($request)
                    ->setStatusCode($response->getStatusCode());
            }

            return $response;
        });
    })->create();
