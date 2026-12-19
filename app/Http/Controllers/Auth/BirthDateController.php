<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\BannedUser;
use App\Models\User;
use App\Rules\BirthDate;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Pide la fecha de nacimiento en dos casos:
 *  - Cuenta nueva con Google: sin ella no se crea (sus datos esperan en la sesión).
 *  - Cuenta anterior sin fecha: al entrar. Puede dejarlo para después.
 */
class BirthDateController extends Controller
{
    public function create(Request $request): Response|RedirectResponse
    {
        if ($redirect = $this->nothingToAsk($request)) {
            return $redirect;
        }

        return Inertia::render('auth/birth-date', ['canSkip' => $request->user() !== null]);
    }

    public function store(Request $request): RedirectResponse
    {
        if ($redirect = $this->nothingToAsk($request)) {
            return $redirect;
        }

        // Sin la edad mínima no hay cuenta, y no se conserva nada de lo que envió Google
        if (! $request->user() && BirthDate::isTooYoung($request->input('birth_date'))) {
            $request->session()->forget(GoogleController::PENDING);

            return to_route('login')->with('error', BirthDate::tooYoungMessage());
        }

        $date = $request->validate(['birth_date' => ['bail', 'required', new BirthDate]])['birth_date'];

        if ($user = $request->user()) {
            $user->forceFill(['birth_date' => $date])->save();

            return redirect()->intended('/');
        }

        return $this->register($request, $date);
    }

    /** «Más tarde»: solo para quien ya tiene cuenta. */
    public function skip(): RedirectResponse
    {
        return redirect()->intended('/');
    }

    private function register(Request $request, string $birthDate): RedirectResponse
    {
        $google = $request->session()->pull(GoogleController::PENDING);

        // Se registró con ese correo mientras tanto: que entre de nuevo y se vinculará
        if (User::where('email', $google['email'])->exists()) {
            return to_route('login');
        }

        // Baneado entre medias
        if (BannedUser::isBanned($google['email'])) {
            return to_route('login')->with('error', __('strikes.banned_email', ['contact' => config('mail.claims')]));
        }

        // Entra con Google. Si quiere una contraseña propia, puede pedirla con «¿Olvidaste tu contraseña?»
        $user = new User([...$google, 'password' => Str::random(40)]);
        $user->forceFill(['birth_date' => $birthDate, 'email_verified_at' => now()])->save();

        Auth::login($user);

        return redirect('/')->with('success', __('auth.registered'));
    }

    private function nothingToAsk(Request $request): ?RedirectResponse
    {
        if ($user = $request->user()) {
            return $user->birth_date ? redirect('/') : null;
        }

        return $request->session()->has(GoogleController::PENDING) ? null : to_route('login');
    }
}
