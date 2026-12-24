<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\ProfileUpdateRequest;
use App\Enums\ArticleType;
use App\Models\Author;
use App\Models\Post;
use App\Models\Series;
use App\Models\Tag;
use App\Models\User;
use App\Models\Work;
use App\Services\AccountDeletionService;
use App\Services\EditorRoleService;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class ProfileController extends Controller
{
    /**
     * Show the user's profile settings page.
     */
    public function edit(Request $request, EditorRoleService $roles): Response
    {
        return Inertia::render('settings/profile', [
            'mustVerifyEmail' => $request->user() instanceof MustVerifyEmail,
            'status' => $request->session()->get('status'),
            'birthDate' => $request->user()->birth_date?->toDateString(),
            'editorLeft' => $request->user()->editorLeft(),
            'editorRole' => $roles->summary($request->user()),
            'accountSummary' => $this->accountSummary($request->user()),
        ]);
    }

    /**
     * Update the user's profile settings.
     */
    public function update(ProfileUpdateRequest $request, EditorRoleService $roles): RedirectResponse
    {
        $request->user()->fill($request->safe()->except(['birth_date', 'current_password', 'keeps_posts']));

        // No es asignable en masa
        if ($birthDate = $request->validated('birth_date')) {
            $request->user()->forceFill(['birth_date' => $birthDate]);
        }

        if ($request->user()->isDirty('email')) {
            $request->user()->email_verified_at = null;
        }

        $request->user()->save();

        // En un ex editor, además oculta o devuelve sus publicaciones
        if ($request->safe()->has('keeps_posts')) {
            $roles->setKeepsPosts($request->user(), $request->safe()->boolean('keeps_posts'));
        }

        return to_route('profile.edit');
    }

    /**
     * Pide borrar la cuenta (AccountDeletionService): se cierra la sesión y, con el ZIP enviado, se borra.
     */
    public function destroy(Request $request, AccountDeletionService $accounts): RedirectResponse
    {
        $user = $request->user();

        $request->validate(
            ['password' => ['required', 'current_password']],
            // Quien entró con Google tiene una contraseña aleatoria que no conoce
            $user->google_id ? ['password.current_password' => __('auth.password_google')] : [],
        );

        // Si no, la web podría quedarse sin administradores
        if ($user->isAdmin()) {
            throw ValidationException::withMessages(['password' => __('auth.admin_cannot_delete')]);
        }

        // Antes de borrar: cerrar sesión guarda el usuario, y uno ya borrado se volvería a crear
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        $accounts->request($user);

        return redirect('/')->with('success', __('auth.deletion_requested'));
    }

    /**
     * Lo que se borra con la cuenta (diálogo de borrado) y lo que ha aportado a las fichas, que se queda.
     *
     * @return array{posts: int, comments: int, contributions: int, isAdmin: bool}
     */
    private function accountSummary(User $user): array
    {
        return [
            'posts'         => Post::withTrashed()->ownedBy($user)->ofArticleType(ArticleType::Work)->count(),
            'comments'      => $user->comments()->count(),
            'contributions' => collect([Work::class, Author::class, Tag::class, Series::class])
                ->sum(fn(string $model) => $model::where('created_by', $user->id)->count()),
            'isAdmin'       => $user->isAdmin(),
        ];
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
            // Tampoco los de un post retirado u oculto
            ->whereHas('post', fn($q) => $q->visibleTo(Auth::user())->whereNull('hidden_at'))
            ->with(['post', 'replies.user:id,uuid,name,avatar'])
            ->latest('id')
            ->get();

        return Inertia::render('settings/history', compact('comments'));

  
    }
}
