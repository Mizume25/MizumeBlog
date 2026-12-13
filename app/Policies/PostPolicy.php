<?php

namespace App\Policies;

use App\Enums\PostType;
use App\Enums\UserRole;
use App\Models\Post;
use App\Models\User;

/**
 * Posts desde el formulario del taller (panel.posts.*).
 * El contenido desde el editor de la vista pública es solo de su autor (OwnPostRequest).
 */
class PostPolicy
{
    /** Crear un artículo: editores y administradores */
    public function create(User $user): bool
    {
        return $user->hasRoleAtLeast(UserRole::Editor);
    }

    /**
     * Editar sus datos y su galería.
     * - legality (contenido legal de la web): solo administradores.
     * - El resto: su autor o un administrador.
     */
    public function update(User $user, Post $post): bool
    {
        return $user->isAdmin() || ($post->type !== PostType::Legality && $post->isOwnedBy($user));
    }

    /** Enviar a la papelera: solo su autor y solo artículos (las páginas del sitio no se borran) */
    public function delete(User $user, Post $post): bool
    {
        return $post->type === PostType::Article && $post->isOwnedBy($user);
    }

    public function restore(User $user, Post $post): bool
    {
        return $this->delete($user, $post);
    }
}
