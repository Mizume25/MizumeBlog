<?php

namespace App\Enums;

/**
 * Qué se reclama (notificación y retirada, aviso legal 2.4):
 * una publicación (y, si se quiere, imágenes de su galería), una obra con su portada, u otra página de la web.
 */
enum ClaimTarget: string
{
    case Post = 'post';
    case Work = 'work';
    case Url = 'url';
}
