<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\EditorRoleRequest;
use App\Models\User;
use App\Services\EditorRoleService;
use Illuminate\Http\RedirectResponse;

/** Baja voluntaria como editor: directa, sin solicitud ni contraseña */
class EditorRoleController extends Controller
{
    public function destroy(EditorRoleRequest $request, EditorRoleService $roles): RedirectResponse
    {
        $heir = User::primaryAdminOrFail();

        // Antes de la baja: decide qué se oculta
        $roles->setKeepsPosts($request->user(), $request->boolean('keeps_posts'));
        $roles->revoke($request->user(), $heir);

        return to_route('profile.edit')->with('success', __('entities.roles.resigned'));
    }
}
