<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;

class GoogleController extends Controller
{
    public function redirect()
    {
        return Socialite::driver('google')
        ->stateless()
        ->with(app()->environment('local') ? ['prompt' => 'select_account'] : [])
        ->redirect();
    }

    public function callback()
    {
        $googleUser = Socialite::driver('google')->stateless()->user();

        $user = User::updateOrCreate(
            ['email' => $googleUser->email],
            [
                'name'            => $googleUser->name,
                'google_id'       => $googleUser->id,
                'avatar'          => $googleUser->avatar,
                'password'        => bcrypt(Str::random(24)),
            ]
        );

        if (!$user->hasVerifiedEmail()) {
            $user->markEmailAsVerified();
        }


        Auth::login($user);

        // updateOrCreate: solo es un registro la primera vez; después es un inicio de sesión
        return $user->wasRecentlyCreated
            ? redirect('/')->with('success', __('auth.registered'))
            : redirect('/');
    }
}
