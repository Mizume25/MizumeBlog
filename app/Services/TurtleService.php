<?php

namespace App\Services;

/**
 * La mascota en el servidor (en React: resources/js/custom/services.ts).
 *
 * En public/Icons/turtle solo están las que tienen licencia (LICENSE.txt): smile.png y load.gif.
 * Los demás estados (dead, angry…) salen como smile.png hasta que haya dibujos propios: basta con añadir el archivo.
 */
final class TurtleService
{
    public const string DIR = 'Icons/turtle/';
    public const string SAFE = self::DIR . 'smile.png';

    /** Ruta en el disco de una imagen de la mascota o, si ya no está, la de smile.png */
    public static function path(string $file): string
    {
        $path = public_path(self::DIR . basename($file));

        return is_file($path) ? $path : public_path(self::SAFE);
    }
}
