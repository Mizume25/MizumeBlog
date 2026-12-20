<?php

namespace App\Enums;

/** Debe coincidir con el enum de la columna posts.type */
enum PostType : string
{
    case Article = 'article';
    case Legality = 'legality';
    case Community = 'community';
    case Policy = 'policies';

    /**
     * Páginas fijas del sitio: las edita cualquier administrador desde su propia página.
     *
     * @return self[]
     */
    public static function sitePages(): array
    {
        return [self::Legality, self::Community];
    }
}
