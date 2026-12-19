<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\BannedUser;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\InvalidStateException;
use Laravel\Socialite\Two\User as GoogleUser;

class GoogleController extends Controller
{
    /** Datos de Google de quien aún no tiene cuenta: esperan en la sesión a que dé su fecha de nacimiento. */
    public const string PENDING = 'google_signup';

    public function redirect()
    {
        return Socialite::driver('google')
            ->with(app()->environment('local') ? ['prompt' => 'select_account'] : [])
            ->redirect();
    }

    public function callback(Request $request): RedirectResponse
    {
        // Ha cancelado en la pantalla de Google
        if ($request->has('error')) {
            return to_route('login');
        }

        try {
            $googleUser = Socialite::driver('google')->user();
        } catch (InvalidStateException) {
            // La respuesta no corresponde a una entrada iniciada en este navegador, o la sesión ha caducado
            return to_route('login')->with('error', __('auth.google_failed'));
        }

        $user = User::firstWhere('email', $googleUser->getEmail());

        if (! $user) {
            // Un correo con baneo en vigor no crea cuenta nueva (quien ya la tiene lo para EnsureNotBanned)
            if (BannedUser::isBanned($googleUser->getEmail())) {
                return to_route('login')->with('error', __('strikes.banned_email', ['contact' => config('mail.claims')]));
            }

            $request->session()->put(self::PENDING, [
                'google_id' => $googleUser->getId(),
                'name'      => $googleUser->getName() ?? Str::before($googleUser->getEmail(), '@'),
                'email'     => $googleUser->getEmail(),
                'avatar'    => $googleUser->getAvatar(),
            ]);

            return to_route('birth-date.create');
        }

        $this->link($user, $googleUser);
        Auth::login($user);

        return $user->birth_date ? redirect('/') : to_route('birth-date.create');
    }

    /** Vincula Google a una cuenta que ya existe, sin tocar su nombre, su foto ni su contraseña. */
    private function link(User $user, GoogleUser $googleUser): void
    {
        $user->google_id = $googleUser->getId();
        $user->avatar ??= $googleUser->getAvatar();

        // Correo sin verificar: la cuenta pudo crearla otra persona con un correo ajeno.
        // Se anulan su contraseña y sus sesiones antes de entregársela a quien sí demuestra que es suyo.
        if (! $user->hasVerifiedEmail()) {
            $user->password = Str::random(40);
            $user->setRememberToken(Str::random(60));
            $user->email_verified_at = now();

            if (config('session.driver') === 'database') {
                DB::connection(config('session.connection'))
                    ->table(config('session.table'))
                    ->where('user_id', $user->id)
                    ->delete();
            }
        }

        $user->save();
    }
}
