<?php

use App\Exceptions\AdultContentRestricted;
use App\Http\Middleware\EnsureNotBanned;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\RoleMiddleware;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\SetLocale;
use Illuminate\Auth\Middleware\EnsureEmailIsVerified;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\SubstituteBindings;
use App\Services\StrikeService;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        // Cabeceras de seguridad, en todas las respuestas
        $middleware->append(SecurityHeaders::class);

        // Al cambiar o recuperar la contraseña se cierran las demás sesiones abiertas
        $middleware->authenticateSessions();

        // El rol se mira antes de buscar la ficha: si no, un 404 diría a cualquiera qué ids existen
        $middleware->prependToPriorityList(before: SubstituteBindings::class, prepend: RoleMiddleware::class);
        $middleware->prependToPriorityList(before: RoleMiddleware::class, prepend: EnsureEmailIsVerified::class);

        // 1. Redirección para usuarios no autenticados
        $middleware->redirectGuestsTo(fn() => route('login'));

        // 2. Definición de alias para middlewares personalizados
        $middleware->alias([
            'admin' => \App\Http\Middleware\AdminMiddleware::class,
            'verified' => EnsureEmailIsVerified::class,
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

        // 4. La cookie 'lang' la escribe el cliente en texto plano, no se cifra
        $middleware->encryptCookies(except: ['lang']);

    })
    ->withExceptions(function (Exceptions $exceptions) {
        // Si el formulario falla, la fecha de nacimiento no se queda en la sesión
        $exceptions->dontFlash(['birth_date']);

        $exceptions->respond(function (Response $response, Throwable $exceptions, Request $request) {
            // Obra para adultos sin edad para verla: su propia página, sin faltas ni la página de error genérica
            if ($exceptions instanceof AdultContentRestricted) {
                return $response;
            }

            // Faltas automáticas: exceso de peticiones y accesos sin permiso. No cambia la respuesta
            if (in_array($response->getStatusCode(), [403, 429], true)) {
                app(StrikeService::class)->blockedRequest($request, $exceptions, $response->getStatusCode());
            }

            // Límite superado al enviar un formulario: solo un aviso (FlashHandler), sin cambiar de página ni perder lo escrito
            if ($response->getStatusCode() === 429 && ($request->expectsJson() || ($request->header('X-Inertia') && ! $request->isMethodSafe()))) {
                // El límite salta antes que SetLocale
                $locale = in_array($request->cookie('lang'), config('app.available_locales'), true) ? $request->cookie('lang') : app()->getLocale();
                $seconds = max(1, (int) $response->headers->get('Retry-After', '60'));
                [$key, $count] = $seconds > 90 ? ['minutes', (int) ceil($seconds / 60)] : ['seconds', $seconds];

                return response()->json(
                    ['message' => trans_choice("access.throttled_{$key}", $count, ['count' => $count], $locale)],
                    429,
                    ['Retry-After' => $seconds],
                );
            }

            if (!app()->environment(['local', 'testing']) && in_array($response->getStatusCode(), [403, 404, 419, 429, 500, 503])) {
                return Inertia::render('Error', ['status' => $response->getStatusCode()])
                    ->toResponse($request)
                    ->setStatusCode($response->getStatusCode());
            }

            return $response;
        });
    })->create();
