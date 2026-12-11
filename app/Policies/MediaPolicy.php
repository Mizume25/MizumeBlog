<?php

namespace App\Policies;

use App\Enums\MediaType;
use App\Enums\UserRole;
use App\Models\Media;
use App\Models\Post;
use App\Models\User;

/**
 * Imágenes (mediateca).
 *
 * - Portadas (cover) y fotos de autor (profile): parte de una ficha, entidad neutra → editores y administradores.
 * - Galería (gallery): parte de un post, entidad propia → su autor o un administrador.
 * - Con una reclamación abierta (sin verificar o en revisión): nadie, es la prueba de la reclamación.
 *   Resuelta, se aplican las reglas normales: la claim conserva una copia (Media::snapshot).
 * - Los reportes no bloquean: retirar la imagen suele ser justo la solución (también guardan la copia).
 */
class MediaPolicy
{
    /**
     * Borrar una imagen (archivo incluido, no hay papelera).
     */
    public function delete(User $user, Media $media): bool
    {
        if ($media->claims()->open()->exists()) {
            return false;
        }

        if ($user->isAdmin()) {
            return true;
        }

        if ($media->collection_name === MediaType::Gallery->value) {
            return $media->model_type === (new Post)->getMorphClass()
                && Post::whereKey($media->model_id)->where('user_id', $user->id)->exists();
        }

        return $user->hasRoleAtLeast(UserRole::Editor);
    }
}
