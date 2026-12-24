<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Update\BanUser;
use App\Http\Requests\Update\DeleteUser;
use App\Http\Requests\Update\UpdateUser;
use App\Models\User;
use App\Services\AccountDeletionService;
use App\Services\AccountModerationService;
use App\Services\EditorRoleService;
use App\Services\FeaturedPostService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;

/**
 * Gestión de usuarios (backoffice → Administración): rol, límite de destacados, baneos y borrado de cuentas.
 */
class UserController extends Controller
{
    public function update(UpdateUser $request, User $user, FeaturedPostService $featured, EditorRoleService $roles): RedirectResponse
    {
        $role = UserRole::from($request->validated('role'));
        $wasEditor = $user->hasRoleAtLeast(UserRole::Editor);
        $willBeEditor = $role->atLeast(UserRole::Editor);
        $removed = 0;

        // Fuera de una transacción común: revoke() y grant() tienen la suya y avisan después de confirmarla
        if ($wasEditor && ! $willBeEditor) {
            $removed = $roles->revoke($user, $request->user(), $request->validated('reason'), byAdmin: true);
        } elseif (! $wasEditor && $willBeEditor) {
            $roles->grant($user, $role, notify: true);
        } else {
            // Entre editor y administrador no se avisa. role no es asignable en masa: forceFill
            DB::transaction(function () use ($request, $user, $role, $roles) {
                $user->forceFill(['role' => $role])->save();

                if (! $user->isAdmin()) {
                    $roles->handOver($user, $request->user());
                }
            });
        }

        // Si baja de lo que usa, quita los destacados que sobran
        $removed += $featured->setQuota($user, (int) $request->validated('featured_quota'));

        $message = __('entities.users.updated', ['name' => $user->name]);

        return back()->with('success', $removed > 0
            ? $message . ' ' . trans_choice('entities.users.unfeatured', $removed, ['count' => $removed])
            : $message);
    }

    public function ban(BanUser $request, User $user, AccountModerationService $moderation): RedirectResponse
    {
        $days = $request->validated('days');

        $moderation->ban($user, $request->user(), $request->validated('reason'), $days === null ? null : (int) $days);

        return back()->with('success', __('entities.users.banned', ['name' => $user->name]));
    }

    public function unban(User $user, AccountModerationService $moderation): RedirectResponse
    {
        $moderation->unban($user);

        return back()->with('success', __('entities.users.unbanned', ['name' => $user->name]));
    }

    public function destroy(DeleteUser $request, User $user, AccountDeletionService $accounts): RedirectResponse
    {
        $name = $user->name;
        $accounts->request($user);

        return back()->with('success', __('entities.users.deleting', ['name' => $name]));
    }
}
