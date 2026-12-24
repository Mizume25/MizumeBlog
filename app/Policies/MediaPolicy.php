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
 * - Sin usar (library): quien la subió o un administrador. Usarla en un post puede cualquiera.
 * - Quien deja de ser editor ya no toca ninguna, tampoco las suyas.
 * - Con una reclamación abierta (sin verificar o en revisión): nadie, es la prueba de la reclamación.
 *   Resuelta, se aplican las reglas normales: la claim conserva una copia (Media::snapshot).
 * - Los reportes no bloquean: retirar la imagen suele ser justo la solución (también guardan la copia).
 */
class MediaPolicy
{
    /** Subir una imagen a la mediateca. Las de un post, desde el post (PostMediaRequest) */
    public function create(User $user): bool
    {
        return $user->hasRoleAtLeast(UserRole::Editor);
    }

    /**
     * Editar sus datos o cambiar el archivo: quien puede borrarla (cambiar el archivo borra el anterior).
     * Si su obra, autor o post está en la papelera, nadie.
     */
    public function update(User $user, Media $media): bool
    {
        return $media->model !== null && $this->delete($user, $media);
    }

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

        if (! $user->hasRoleAtLeast(UserRole::Editor)) {
            return false;
        }

        if ($media->collection_name === MediaType::Gallery->value) {
            return $media->model_type === (new Post)->getMorphClass()
                && Post::whereKey($media->model_id)->where('user_id', $user->id)->exists();
        }

        if ($media->collection_name === MediaType::Library->value) {
            return $media->model_type === $user->getMorphClass() && (int) $media->model_id === $user->id;
        }

        return true;
    }
}
