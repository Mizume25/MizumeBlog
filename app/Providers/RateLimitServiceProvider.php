<?php

namespace App\Providers;

use Closure;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

/**
 * Límites de peticiones. Cada grupo tiene su propio contador: gastar uno no afecta a los demás.
 * Toda ruta que envía datos lleva el suyo (RateLimitTest falla si se añade una sin él).
 *
 * Insistir en `comments`, `revisions` o `external-api` suma faltas (StrikeService::throttledType).
 * Los demás no: en `content` y `uploads`, un reintento por mala conexión no es un abuso.
 */
class RateLimitServiceProvider extends ServiceProvider
{
    /** Por minuto y persona: usuario o, sin cuenta, IP */
    private const array PER_MINUTE = [
        'account'      => 10,   // perfil, contraseña y borrar la cuenta
        'verify'       => 6,    // enlaces de los correos
        'comments'     => 10,
        'content'      => 30,   // texto de un post: amplio, para no frenar a quien escribe
        'uploads'      => 30,
        'csv'          => 20,
        'posts'        => 20,
        'external-api' => 20,   // también los administradores: cada una llama a un servicio ajeno
        'drive'        => 10,
        'drive-picker' => 30,
        'pdf'          => 10,
        'backoffice'   => 60,
        'search'       => 90,   // amplio, por los buscadores de internet
    ];

    public function boot(): void
    {
        foreach (self::PER_MINUTE as $name => $max) {
            RateLimiter::for($name, fn(Request $request) => Limit::perMinute($max)->by(self::who($request)));
        }

        // Entrar, con contraseña o con Google. LoginRequest frena además a los 5 fallos por correo e IP;
        // este, a quien prueba la misma contraseña en muchas cuentas
        RateLimiter::for('login', fn(Request $request) => Limit::perMinute(20)->by($request->ip()));

        // Crear cuentas. Los envíos con errores solo cuentan para el límite por minuto
        RateLimiter::for('register', fn(Request $request) => [
            Limit::perMinute(10)->by('minute:' . $request->ip()),
            Limit::perHour(5)->by('hour:' . $request->ip())->after(self::withoutErrors()),
        ]);

        // Cada envío es un correo a alguien: por destinatario y, más amplio, por IP
        RateLimiter::for('mail', fn(Request $request) => [
            Limit::perHour(5)->by('to:' . ($request->user()?->id ?? Str::lower((string) $request->string('email')))),
            Limit::perHour(20)->by('ip:' . $request->ip()),
        ]);

        // Reportes, reclamaciones y solicitudes de editor: alguien tiene que leerlos
        RateLimiter::for('moderation', fn(Request $request) => [
            Limit::perMinute(10)->by('minute:' . self::who($request)),
            Limit::perHour(10)->by('hour:' . self::who($request))->after(self::withoutErrors()),
        ]);

        // Crear, editar y borrar fichas e imágenes de la comunidad: cada cambio es un ticket que alguien revisa.
        // Los envíos con errores no cuentan. Los administradores, sin límite
        RateLimiter::for('revisions', fn(Request $request) => $request->user()?->isAdmin()
            ? Limit::none()
            : Limit::perHour(20)->by(self::who($request))->after(self::withoutErrors()));
    }

    private static function who(Request $request): string
    {
        return (string) ($request->user()?->id ?: $request->ip());
    }

    private static function withoutErrors(): Closure
    {
        return fn() => ! session()->has('errors');
    }
}
