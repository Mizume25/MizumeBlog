<?php

namespace App\Enums;

/** Por qué ha fallado una petición a Google Drive */
enum DriveError: string
{
    /** Permiso retirado o caducado */
    case Auth = 'auth';
    /** El Drive del usuario está lleno */
    case Quota = 'quota';
    case NotFound = 'not_found';
    /** Límite de peticiones, error de Google o sin conexión: vale la pena reintentar */
    case Temporary = 'temporary';
    case Unknown = 'unknown';
}
