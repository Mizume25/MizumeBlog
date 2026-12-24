<?php

namespace App\Enums;

/** Por qué un post está oculto (posts.hidden_reason) */
enum PostHiddenReason: string
{
    case AuthorLeft = 'author_left';
    case Banned = 'banned';
    case AccountDeletion = 'account_deletion';
    /** Retirado por un administrador: no vuelve al recuperar el autor el rol o levantarle el baneo */
    case Moderation = 'moderation';
}
