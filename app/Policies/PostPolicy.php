<?php

namespace App\Policies;

use App\Enums\PostType;
use App\Enums\UserRole;
use App\Models\Post;
use App\Models\User;

/**
 * Posts desde el formulario del taller (panel.posts.*).
 * El contenido desde el editor de la vista pública: OwnPostRequest.
 *
 * Las biografías (artículos de un autor) son de la comunidad: las edita cualquier editor.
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
     * - Biografía de un autor: cualquier editor (pasa por revisión).
     * - El resto: su autor o un administrador.
     */
    public function update(User $user, Post $post): bool
    {
        return $user->isAdmin() || ($post->type !== PostType::Legality && $post->canBeWrittenBy($user));
    }

    /**
     * Enviar a la papelera: un artículo, solo su autor mientras sea editor; una política, un administrador. El resto de páginas
     * del sitio (legality, community) no se borran.
     * Una biografía, solo un administrador: es la única de ese autor en toda la web.
     */
    public function delete(User $user, Post $post): bool
    {
        return match ($post->type) {
            PostType::Article => $post->isAuthorArticle() ? $user->isAdmin() : $post->canBeWrittenBy($user),
            PostType::Policy  => $user->isAdmin(),
            default           => false,
        };
    }

    public function restore(User $user, Post $post): bool
    {
        return $this->delete($user, $post);
    }
}
