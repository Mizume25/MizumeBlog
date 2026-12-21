<?php

namespace App\Rules;

use Illuminate\Http\UploadedFile;

/**
 * Regla «safe_image» (AppServiceProvider): la imagen se abre de verdad y tiene un tamaño razonable.
 *
 * mimes solo mira los primeros bytes. Un archivo de 1 KB puede declarar 30000 x 30000 píxeles y agotar la
 * memoria del servidor al recortarlo; por eso el tamaño se mira en la cabecera, antes de abrirlo.
 */
class SafeImage
{
    private const array TYPES = [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP];

    public function validate(string $attribute, mixed $value): bool
    {
        // Lo que no es un archivo lo rechazan las demás reglas
        if (! $value instanceof UploadedFile || ! $value->isValid()) {
            return true;
        }

        return self::accepts((string) file_get_contents($value->getRealPath()));
    }

    /** También para las portadas descargadas de las API (ApiImportService) */
    public static function accepts(string $contents): bool
    {
        [$width, $height, $type] = @getimagesizefromstring($contents) ?: [0, 0, null];

        if ($width < 1 || $height < 1 || ! in_array($type, self::TYPES, true)) {
            return false;
        }

        if (max($width, $height) > config('security.images.max_side') || $width * $height > config('security.images.max_pixels')) {
            return false;
        }

        return @imagecreatefromstring($contents) !== false;
    }
}
