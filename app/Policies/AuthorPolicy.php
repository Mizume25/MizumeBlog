<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\User;
use App\Models\Author;

/**
 * Autores: fichas de la comunidad. Cualquier editor los crea, edita y borra (a la papelera);
 * un administrador revisa después cada cambio (RevisionService). created_by no da permisos.
 */
class AuthorPolicy
{
    public function create(User $user): bool
    {
        return $user->hasRoleAtLeast(UserRole::Editor);
    }

    public function update(User $user, Author $author): bool
    {
        return $user->hasRoleAtLeast(UserRole::Editor);
    }

    public function delete(User $user, Author $author): bool
    {
        return $user->hasRoleAtLeast(UserRole::Editor);
    }

    public function restore(User $user, Author $author): bool
    {
        return $user->isAdmin();
    }
}
