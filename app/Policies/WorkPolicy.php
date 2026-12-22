<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\User;
use App\Models\Work;

/**
 * Obras: fichas de la comunidad. Cualquier editor las crea, edita y borra (a la papelera);
 * un administrador revisa después cada cambio (RevisionService). created_by no da permisos.
 */
class WorkPolicy
{
    public function create(User $user): bool
    {
        return $user->hasRoleAtLeast(UserRole::Editor);
    }

    /** Una obra para adultos, solo quien puede verla (un editor puede tener menos de 18) */
    public function update(User $user, Work $work): bool
    {
        return $user->hasRoleAtLeast(UserRole::Editor) && (! $work->is_adult || $user->canSeeAdultContent());
    }

    public function delete(User $user, Work $work): bool
    {
        return $this->update($user, $work);
    }

    /** Marcarla para adultos, cualquier editor; desmarcarla, solo un administrador */
    public function unmarkAdult(User $user, Work $work): bool
    {
        return $user->isAdmin();
    }

    public function restore(User $user, Work $work): bool
    {
        return $user->isAdmin();
    }
}
