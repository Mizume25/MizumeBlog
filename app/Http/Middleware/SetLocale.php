<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    /**
     * Aplica el idioma enviado por el cliente en la cookie 'lang'.
     * Si no llega o no está soportado, se queda el APP_LOCALE.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $lang = $request->cookie('lang');

        if (in_array($lang, config('app.available_locales'), true)) {
            App::setLocale($lang);
            $this->remember($request->user(), $lang);
        }

        return $next($request);
    }

    /** Guarda el idioma para sus correos (users.locale). Solo escribe si cambia, sin tocar updated_at */
    private function remember(?User $user, string $lang): void
    {
        if (! $user || $user->locale === $lang) {
            return;
        }

        User::query()->whereKey($user->id)->toBase()->update(['locale' => $lang]);
        $user->forceFill(['locale' => $lang])->syncOriginalAttribute('locale');
    }
}
