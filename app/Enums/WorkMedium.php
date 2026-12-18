<?php

namespace App\Enums;

enum WorkMedium : string
{
    case Libro = 'libro';
    case Poema = 'poema';
    case NovelaLigera = 'novela_ligera';
    case Novela = 'novela';
    case Anime = 'anime';
    case Manga = 'manga';
    case Pelicula = 'pelicula';
    case NovelaVisual = 'novela_visual';

    /** Categoría a la que pertenece. Igual que MEDIUM_BY_CATEGORY (work-form-constants.ts) */
    public function category(): WorkCategory
    {
        return match ($this) {
            self::Libro, self::Poema, self::Novela => WorkCategory::Literatura,
            default                                => WorkCategory::AnimeManga,
        };
    }
}
