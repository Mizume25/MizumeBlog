<?php

namespace App\DTO\HardCover;

/** Un libro tal como llega de Hardcover. Solo datos: no hace peticiones. */
final readonly class HardCoverWork
{
    private const int MAX_SYNONYMS = 30;
    private const int MAX_TAGS = 5;
    private const int MAX_WARNINGS = 10;

    public function __construct(
        public int $id,
        public string $title,
        public array $synonyms,
        public ?HardCoverCategory $category,
        public ?string $sinopsi,
        public ?string $releaseDate,
        public array $authors,
        public array $tags,
        public ?string $cover,
        /** Avisos de contenido que ponen los lectores de Hardcover («Violence», «Sexual assault»…) */
        public array $contentWarnings = [],
    ) {}

    public static function fromApi(array $book): self
    {
        return new self(
            id: $book['id'],
            title: $book['title'] ?? '',
            synonyms: self::synonyms($book),
            category: HardCoverCategory::tryFrom($book['book_category_id'] ?? 0),
            sinopsi: $book['description'] ?? null,
            releaseDate: $book['release_date'] ?? null,
            authors: array_column($book['contributions'] ?? [], 'author'),
            tags: array_slice(array_column($book['cached_tags']['Genre'] ?? [], 'tag'), 0, self::MAX_TAGS),
            cover: $book['image']['url'] ?? null,
            contentWarnings: array_slice(array_column($book['cached_tags']['Content Warning'] ?? [], 'tag'), 0, self::MAX_WARNINGS),
        );
    }


    private static function synonyms(array $book): array
    {
        return collect($book['editions'] ?? [])
            ->pluck('title')
            ->filter()
            ->unique(fn (string $title) => mb_strtolower($title))
            ->reject(fn (string $title) => mb_strtolower($title) === mb_strtolower($book['title'] ?? ''))
            ->take(self::MAX_SYNONYMS)
            ->values()
            ->all();
    }
}
