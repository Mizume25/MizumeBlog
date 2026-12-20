<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Series;
use App\Models\User;

/**
 * Series y universos: de la comunidad, las gestionan editores y administradores.
 */
class SeriesPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRoleAtLeast(UserRole::Editor);
    }

    public function create(User $user): bool
    {
        return $user->hasRoleAtLeast(UserRole::Editor);
    }

    public function update(User $user, Series $series): bool
    {
        return $user->hasRoleAtLeast(UserRole::Editor);
    }

    /** A la papelera: un administrador puede restaurarla desde su ticket */
    public function delete(User $user, Series $series): bool
    {
        return $user->hasRoleAtLeast(UserRole::Editor);
    }
}
