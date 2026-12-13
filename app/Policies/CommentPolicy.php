<?php

namespace App\Policies;

use App\Models\Comment;
use App\Models\User;

/**
 * Comentarios: el texto solo lo cambia su autor; borrar, su autor o un administrador.
 */
class CommentPolicy
{
    public function update(User $user, Comment $comment): bool
    {
        return $comment->user_id === $user->id;
    }

    public function delete(User $user, Comment $comment): bool
    {
        return $user->isAdmin() || $comment->user_id === $user->id;
    }
}
