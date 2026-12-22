<?php

namespace App\Exceptions;

use App\Enums\AdultAccess;
use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;
use RuntimeException;
use Symfony\Component\HttpFoundation\Response;

/**
 * Enlace directo a una obra, post o autor para adultos sin poder verlo: 403 con la página
 * «Contenido no disponible para tu edad», sin título, portada ni sinopsis.
 * No cuenta como acceso sin permiso para las faltas automáticas (bootstrap/app.php).
 */
class AdultContentRestricted extends RuntimeException
{
    /** Corta la petición si $user no puede ver contenido para adultos */
    public static function unless(bool $isAdult, ?User $user): void
    {
        if ($isAdult && ! User::adultAccessOf($user)->allowed()) {
            throw new self;
        }
    }

    public function render(Request $request): Response
    {
        return Inertia::render('age-restricted', ['access' => User::adultAccessOf($request->user())->value])
            ->toResponse($request)
            ->setStatusCode(403)
            // Que no se indexe la página ni quede en la caché compartida
            ->withHeaders(['X-Robots-Tag' => 'noindex', 'Cache-Control' => 'private, no-store']);
    }
}
