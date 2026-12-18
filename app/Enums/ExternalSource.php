<?php

namespace App\Enums;

/**
 * APIs de las que se importan fichas (api-tickets.md). Añadir otra API = su hijo de ApiSource + un valor aquí.
 * El valor es el mismo que la marca de las portadas copiadas (Media::IMPORTED_FROM).
 */
enum ExternalSource: string
{
    case Hardcover = 'hardcover';

    /** Nombre para mostrar: «Datos de Hardcover» */
    public function label(): string
    {
        return match ($this) {
            self::Hardcover => 'Hardcover',
        };
    }

    /** ImportedWork::$source trae el nombre («Hardcover») */
    public static function fromName(string $name): self
    {
        return self::from(strtolower($name));
    }
}
