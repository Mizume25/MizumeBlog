<?php

namespace App\Enums;

/** A quién va dirigida una política (posts.audience). Debe coincidir con el enum de la columna */
enum PolicyAudience: string
{
    /** Todos: invitados, usuarios, editores y administradores */
    case Users = 'users';

    /** Editores y administradores. Los demás no la ven en el índice, pero pueden abrir su enlace */
    case Editors = 'editors';
}
