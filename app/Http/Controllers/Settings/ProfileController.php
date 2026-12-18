<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\ProfileUpdateRequest;
use App\Models\Comment;
use App\Models\Post;
use App\Services\Drive\DriveBackupService;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class ProfileController extends Controller
{
    /**
     * Show the user's profile settings page.
     */
    public function edit(Request $request): Response
    {
        return Inertia::render('settings/profile', [
            'mustVerifyEmail' => $request->user() instanceof MustVerifyEmail,
            'status' => $request->session()->get('status'),
            'birthDate' => $request->user()->birth_date?->toDateString(),
        ]);
    }

    /**
     * Update the user's profile settings.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $request->user()->fill($request->safe()->except('birth_date'));

        // No es asignable en masa
        if ($birthDate = $request->validated('birth_date')) {
            $request->user()->forceFill(['birth_date' => $birthDate]);
        }

        if ($request->user()->isDirty('email')) {
            $request->user()->email_verified_at = null;
        }

        $request->user()->save();

        return to_route('profile.edit');
    }

    /**
     * Delete the user's account.
     */
    public function destroy(Request $request, DriveBackupService $drive): RedirectResponse
    {
        $request->validate([
            'password' => ['required', 'current_password'],
        ]);

        $user = $request->user();

        // Al borrar la cuenta se retira también el permiso en Google, no solo la fila
        if ($user->driveConnection) {
            $drive->disconnect($user->driveConnection);
        }

        Auth::logout();

        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }

    public function appearance()
    {
        return Inertia::render('settings/appearance');
    }

    /**
     * Historial de Comentarios de Usuario
     * 
     */
    public function history()
    {
        $comments = Auth::user()->comments()
            ->with(['post', 'replies.user'])
            ->latest('id')
            ->get();

        return Inertia::render('settings/history', compact('comments'));

  
    }
}
