<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\ProfileUpdateRequest;
use App\Models\Comment;
use App\Models\Post;
use App\Models\Quote;
use App\Models\Report;
use App\Models\User;
use App\Services\Drive\DriveBackupService;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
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
        $request->user()->fill($request->safe()->except(['birth_date', 'current_password']));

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

        // Antes de cerrar la sesión: lo publicado es parte de la web y no se borra con la cuenta
        if ($this->ownsSiteContent($user)) {
            throw ValidationException::withMessages([
                'password' => __('auth.delete_with_content', ['email' => config('mail.claims')]),
            ]);
        }

        // Al borrar la cuenta se retira también el permiso en Google, no solo la fila
        if ($user->driveConnection) {
            $drive->disconnect($user->driveConnection);
        }

        Auth::logout();

        DB::transaction(function () use ($user) {
            // Los comentarios se van con la cuenta (política de privacidad) y, como al borrar uno, sus respuestas
            $comments = Comment::where('user_id', $user->id)->pluck('id');
            Comment::whereIn('parent_id', $comments)->delete();
            Comment::whereIn('id', $comments)->delete();

            $user->delete();
        });

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }

    /** Publicaciones (también en la papelera), citas o reportes resueltos: la base de datos no deja borrar a su autor */
    private function ownsSiteContent(User $user): bool
    {
        return $user->posts()->withTrashed()->exists()
            || Quote::where('user_id', $user->id)->exists()
            || Report::where('resolved_by', $user->id)->exists();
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
        // Sin los de obras para adultos si ya no puede verlas (p. ej. se marcó la obra después): llevan su título
        $comments = Auth::user()->comments()
            ->whereHas('post', fn($q) => $q->visibleTo(Auth::user()))
            ->with(['post', 'replies.user:id,uuid,name,avatar'])
            ->latest('id')
            ->get();

        return Inertia::render('settings/history', compact('comments'));

  
    }
}
