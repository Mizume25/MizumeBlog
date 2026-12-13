<?php

namespace App\Enums;

/**
 * Origen de una revisión:
 * user      → cambio de un editor
 * moderator → cambio de un administrador
 * system    → cambio sin usuario autenticado (seeders, comandos, tinker)
 */
enum RevisionSource: string
{
    case User = 'user';
    case Moderator = 'moderator';
    case System = 'system';
}
