<?php

namespace App\DTO\AniList;

/** Una obra tal como llega de AniList. Solo datos: no hace peticiones (AniListMapper la convierte). */
final readonly class AniListWork
{
    public function __construct(
        public int $id,
        /** ANIME o MANGA (las novelas ligeras también son MANGA) */
        public ?string $type,
        /** TV, MOVIE, OVA, MANGA, NOVEL, ONE_SHOT… */
        public ?string $format,
        /** FINISHED, RELEASING, HIATUS, CANCELLED, NOT_YET_RELEASED */
        public ?string $status,
        public ?string $url,
        /** { romaji, english, native } */
        public array $titles,
        /** Sin decir el idioma de cada uno */
        public array $synonyms,
        /** Con HTML y spoilers ~!…!~ */
        public ?string $description,
        /** { year, month, day }: puede faltar cualquiera */
        public array $startDate,
        public ?int $episodes,
        public ?int $chapters,
        public ?int $volumes,
        /** Minutos de la película o de cada episodio */
        public ?int $minutes,
        public array $genres,
        /** [{ name, rank, isMediaSpoiler, isGeneralSpoiler, isAdult }] */
        public array $tags,
        /** [{ name }], solo los principales */
        public array $studios,
        /** [{ role, node: { id, name: { first, middle, last }, dateOfBirth: { year }, description } }] */
        public array $staff,
        /** [{ site, url, type }] */
        public array $links,
        public ?string $cover,
        public bool $isAdult = false,
    ) {}

    public static function fromApi(array $media): self
    {
        return new self(
            id: $media['id'],
            type: $media['type'] ?? null,
            format: $media['format'] ?? null,
            status: $media['status'] ?? null,
            url: $media['siteUrl'] ?? null,
            titles: $media['title'] ?? [],
            synonyms: $media['synonyms'] ?? [],
            description: $media['description'] ?? null,
            startDate: $media['startDate'] ?? [],
            episodes: $media['episodes'] ?? null,
            chapters: $media['chapters'] ?? null,
            volumes: $media['volumes'] ?? null,
            minutes: $media['duration'] ?? null,
            genres: $media['genres'] ?? [],
            tags: $media['tags'] ?? [],
            studios: $media['studios']['nodes'] ?? [],
            staff: $media['staff']['edges'] ?? [],
            links: $media['externalLinks'] ?? [],
            cover: $media['coverImage']['extraLarge'] ?? null,
            isAdult: (bool) ($media['isAdult'] ?? false),
        );
    }
}
