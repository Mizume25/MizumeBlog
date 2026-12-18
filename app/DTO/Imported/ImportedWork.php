<?php

namespace App\DTO\Imported;

use App\Enums\WorkCategory;
use App\Enums\WorkMedium;

/**
 * Obra de una API externa convertida a los campos de MizumeBlog (Work, Author, Tag).
 * Común a todas las fuentes: el alta (ApiImportService) y el diálogo solo conocen esta clase.
 *
 * Los textos se guardan tal cual llegan, en inglés: title.en, sinopsi.en, description.en y name.en.
 */
final readonly class ImportedWork
{
    /**
     * @param ImportedAuthor[] $authors
     * @param string[] $tags
     * @param string[] $synonyms Sin columna todavía (work-synonyms.md): solo se enseñan
     */
    public function __construct(
        /** Nombre de la fuente: «Hardcover» */
        public string $source,
        public string $externalId,
        /** Ficha en la fuente */
        public string $url,
        public string $title,
        public ?string $sinopsi,
        /** Y-m-d, solo si llega completa */
        public ?string $publishDate,
        /** null: el tipo de la fuente no encaja con ninguno y lo elige el editor */
        public ?WorkCategory $category,
        public ?WorkMedium $medium,
        public array $authors,
        public array $tags,
        public array $synonyms,
        /** Portada en el servidor de la fuente. Se copia solo si la fuente lo permite (ApiImportService, $coverHosts) */
        public ?string $cover,
        /** Avisos de contenido de la fuente: solo pistas para el editor, no se guardan */
        public array $contentWarnings = [],
        /** Parece un volumen suelto (manga, novela ligera): se crearía una obra por tomo */
        public bool $isVolume = false,
    ) {}

    public function toArray(): array
    {
        return [
            'source'       => $this->source,
            'external_id'  => $this->externalId,
            'url'          => $this->url,
            'title'        => $this->title,
            'sinopsi'      => $this->sinopsi,
            'publish_date' => $this->publishDate,
            'category'     => $this->category?->value,
            'medium'       => $this->medium?->value,
            'authors'      => array_map(fn(ImportedAuthor $author) => $author->toArray(), $this->authors),
            'tags'         => $this->tags,
            'synonyms'     => $this->synonyms,
            'cover'        => $this->cover,
            'content_warnings' => $this->contentWarnings,
            'is_volume'    => $this->isVolume,
        ];
    }
}
