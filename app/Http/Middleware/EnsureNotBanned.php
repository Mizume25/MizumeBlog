<?php

namespace App\Http\Middleware;

use App\Models\BannedUser;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Echa a quien tiene un baneo en vigor, en la siguiente petición: cubre el login, Google, «recordarme»
 * y las sesiones que ya estaban abiertas. Va después de HandleInertiaRequests (convierte los 302 en 303).
 * No se cachea: una consulta por petición con sesión, a cambio de no dejar pasar a nadie.
 */
class EnsureNotBanned
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        $ban = $user ? BannedUser::activeFor($user->email) : null;

        if (! $ban) {
            return $next($request);
        }

        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        if ($request->expectsJson() && ! $request->header('X-Inertia')) {
            return response()->json(['message' => __('strikes.banned_api')], 403);
        }

        $request->session()->put('ban', [
            'permanent' => $ban->isPermanent(),
            'until'     => $ban->expires_at?->toIso8601String(),
        ]);

        return redirect()->route('banned');
    }
}
