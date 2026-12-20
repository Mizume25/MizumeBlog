<?php

namespace App\Enums;

/**
 * APIs de las que se importan fichas. Añadir otra API = su hijo de ApiSource + un valor aquí.
 * El valor es el mismo que la marca de las portadas copiadas (Media::IMPORTED_FROM).
 */
enum ExternalSource: string
{
    case Hardcover = 'hardcover';
    case AniList = 'anilist';
    case Vndb = 'vndb';

    /** Nombre para mostrar: «Datos de Hardcover» */
    public function label(): string
    {
        return match ($this) {
            self::Hardcover => 'Hardcover',
            self::AniList   => 'AniList',
            self::Vndb      => 'VNDB',
        };
    }

    /** Comienzo de los enlaces a su web: encuentra las portadas copiadas por su crédito */
    public function site(): string
    {
        return match ($this) {
            self::Hardcover => 'https://hardcover.app/',
            self::AniList   => 'https://anilist.co/',
            self::Vndb      => 'https://vndb.org/',
        };
    }

    /**
     * Licencia de sus datos, si obliga a citarla en cada ficha. null = basta con el enlace a la fuente.
     *
     * @return array{name: string, url: string}|null
     */
    public function license(): ?array
    {
        return match ($this) {
            self::Hardcover,
            self::AniList   => null,
            self::Vndb      => ['name' => 'Open Database License', 'url' => 'https://opendatacommons.org/licenses/odbl/1-0/'],
        };
    }

    /** Interruptor de .env de sus portadas. Apagado, no se copia ninguna nueva o, si se enlazan, deja de verse ninguna */
    public function coversSwitch(): string
    {
        return match ($this) {
            self::Hardcover => 'HARD_COVER_COPY_COVERS',
            self::AniList   => 'ANILIST_LINK_COVERS',
            self::Vndb      => 'VNDB_COPY_COVERS',
        };
    }

    public function copiesCovers(): bool
    {
        return (bool) match ($this) {
            self::Hardcover => config('services.hard_cover.copy_covers'),
            self::AniList   => false,
            self::Vndb      => config('services.vndb.copy_covers'),
        };
    }

    /** Su portada se enseña desde su servidor, sin copiarla (ExternalReference::linkedCover) */
    public function hostsCovers(): bool
    {
        return $this === self::AniList;
    }

    public function linksCovers(): bool
    {
        return $this->hostsCovers() && (bool) config('services.anilist.link_covers');
    }

    /** ImportedWork::$source trae el nombre («Hardcover») */
    public static function fromName(string $name): self
    {
        return self::from(strtolower($name));
    }
}
