<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Tag;
use App\Models\User;

/**
 * Tags: los gestionan editores y administradores. Borrar para siempre, solo administradores.
 */
class TagPolicy
{
    /**
     * Ver el listado (manage).
     */
    public function viewAny(User $user): bool
    {
        return $user->hasRoleAtLeast(UserRole::Editor);
    }

    /**
     * Crear un tag.
     */
    public function create(User $user): bool
    {
        return $user->hasRoleAtLeast(UserRole::Editor);
    }

    /**
     * Editar un tag.
     */
    public function update(User $user, Tag $tag): bool
    {
        return $user->hasRoleAtLeast(UserRole::Editor);
    }

    /**
     * Borrar un tag (a la papelera).
     */
    public function delete(User $user, Tag $tag): bool
    {
        return $user->hasRoleAtLeast(UserRole::Editor);
    }

    /**
     * Restaurar un tag de la papelera.
     */
    public function restore(User $user, Tag $tag): bool
    {
        return $user->hasRoleAtLeast(UserRole::Editor);
    }

    /**
     * Borrar un tag para siempre.
     */
    public function forceDelete(User $user, Tag $tag): bool
    {
        return $user->isAdmin();
    }
}
