<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\BannedUser;
use App\Models\User;
use App\Rules\BirthDate;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules;
use Inertia\Inertia;
use Inertia\Response;

class RegisteredUserController extends Controller
{
    /**
     * Show the registration page.
     */
    public function create(): Response
    {
        return Inertia::render('auth/register');
    }

    /**
     * Handle an incoming registration request.
     *
     * @throws \Illuminate\Validation\ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:'.User::class,
                // Un correo con baneo en vigor no vuelve a registrarse
                fn(string $attribute, mixed $value, $fail) => BannedUser::isBanned((string) $value)
                    && $fail(__('strikes.banned_email', ['contact' => config('mail.claims')]))],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
            'birth_date' => ['bail', 'required', new BirthDate],
        ]);

        // birth_date no es asignable en masa
        $user = new User([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
        ]);
        $user->forceFill(['birth_date' => $request->birth_date])->save();

        event(new Registered($user));

        Auth::login($user);

        return redirect()->intended(route('verification.notice', absolute: false));
    }
}
