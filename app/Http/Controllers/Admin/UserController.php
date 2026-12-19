<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Update\UpdateUser;
use App\Models\Post;
use App\Models\User;
use App\Services\Drive\DriveBackupService;
use App\Services\FeaturedPostService;
use App\Services\StrikeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;

/**
 * Gestión de usuarios (backoffice → Administración): rol y límite de destacados.
 */
class UserController extends Controller
{
    public function update(UpdateUser $request, User $user, FeaturedPostService $featured, StrikeService $strikes, DriveBackupService $drive): RedirectResponse
    {
        // role no es asignable en masa: forceFill
        $removed = DB::transaction(function () use ($request, $user, $featured) {
            $user->forceFill(['role' => UserRole::from($request->validated('role'))])->save();

            // Las biografías de autores son siempre de un administrador: si deja de serlo, pasan a quien lo cambia
            if (! $user->isAdmin()) {
                Post::withTrashed()->ownedBy($user)->whereNotNull('author_id')->toBase()->update(['user_id' => $request->user()->id]);
            }

            // Si baja de lo que usa, quita los destacados que sobran
            return $featured->setQuota($user, (int) $request->validated('featured_quota'));
        });

        // Drive es solo para quien publica: si deja de ser editor, se retira el permiso (su copia se conserva)
        if (! $user->hasRoleAtLeast(UserRole::Editor) && $user->driveConnection) {
            $drive->disconnect($user->driveConnection);
        }

        if ($request->boolean('unban')) {
            $strikes->lift($user);
        }

        $message = __('entities.users.updated', ['name' => $user->name]);

        return back()->with('success', $removed > 0
            ? $message . ' ' . trans_choice('entities.users.unfeatured', $removed, ['count' => $removed])
            : $message);
    }
}
