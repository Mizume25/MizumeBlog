<?php

namespace App\Enums;

/**
 * Si quien mira puede ver las obras para adultos y, si no, por qué (User::adultAccess).
 * El frontend lo usa para el aviso fijo de las listas y la página de contenido no disponible.
 */
enum AdultAccess: string
{
    /** Las ve: 18 años o más, o administrador */
    case Allowed = 'allowed';
    /** Invitado: no se sabe su edad */
    case Guest = 'guest';
    /** Cuenta sin fecha de nacimiento (anterior al registro con fecha) */
    case Missing = 'missing';
    /** Menor de 18 */
    case Minor = 'minor';
    /** Función apagada (ADULT_CONTENT_ENABLED): nadie salvo el administrador, y sin aviso */
    case Disabled = 'disabled';

    public function allowed(): bool
    {
        return $this === self::Allowed;
    }
}
