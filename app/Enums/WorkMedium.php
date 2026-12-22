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
    case NovelaWeb = 'novela_web';

    /** Categoría a la que pertenece. Igual que MEDIUM_BY_CATEGORY (work-form-constants.ts) */
    public function category(): WorkCategory
    {
        return match ($this) {
            self::Libro, self::Poema, self::Novela => WorkCategory::Literatura,
            default                                => WorkCategory::AnimeManga,
        };
    }

    /**
     * Medios en los que el mismo título es la misma obra (aviso de duplicados). En literatura, todos: un texto
     * puede estar como libro o como novela. En animemanga, solo el suyo: el anime y el manga son dos obras.
     *
     * @return self[]
     */
    public function comparable(): array
    {
        return $this->category() === WorkCategory::Literatura
            ? array_values(array_filter(self::cases(), fn(self $medium) => $medium->category() === WorkCategory::Literatura))
            : [$this];
    }
}
