<?php

namespace App\DTO\Vndb;

/** Una novela visual tal como llega de VNDB. Solo datos: no hace peticiones (VndbMapper la convierte). */
final readonly class VndbWork
{
    public function __construct(
        /** «v2002» */
        public string $id,
        /** En alfabeto latino, en su idioma original */
        public string $title,
        /** Con la escritura original */
        public ?string $altTitle,
        /** [{ lang, title, latin, official }] */
        public array $titles,
        public array $aliases,
        /** Con códigos [b], [url=…], [spoiler] */
        public ?string $description,
        /** «2009-10-15», «2009-10», «2009» o «TBA» */
        public ?string $released,
        /** 0 terminada, 1 en desarrollo, 2 cancelada */
        public ?int $devStatus,
        /** Duración media según sus lectores */
        public ?int $minutes,
        /** [{ id: «p42», name, description }] */
        public array $developers,
        /** [{ id: «s552», eid, role, note, name, description }] */
        public array $staff,
        /** [{ name, category, rating, spoiler, lie }] */
        public array $tags,
        /** [{ name: «enwiki», label, url }] */
        public array $links,
        /** { url, thumbnail, sexual, violence, votecount } */
        public ?array $image,
        /** Tiene lanzamientos con contenido erótico (Vndb::fetch lo averigua) */
        public bool $isAdult = false,
    ) {}

    public static function fromApi(array $novel, bool $isAdult = false): self
    {
        return new self(
            id: $novel['id'],
            title: $novel['title'] ?? '',
            altTitle: $novel['alttitle'] ?? null,
            titles: $novel['titles'] ?? [],
            aliases: $novel['aliases'] ?? [],
            description: $novel['description'] ?? null,
            released: $novel['released'] ?? null,
            devStatus: $novel['devstatus'] ?? null,
            minutes: $novel['length_minutes'] ?? null,
            developers: $novel['developers'] ?? [],
            staff: $novel['staff'] ?? [],
            tags: $novel['tags'] ?? [],
            links: $novel['extlinks'] ?? [],
            image: $novel['image'] ?? null,
            isAdult: $isAdult,
        );
    }
}
