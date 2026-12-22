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
     * @param string[] $synonyms Títulos alternativos (Work::$synonyms)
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
        /** Título oficial en español, solo si la fuente dice el idioma. Si no, lo escribe el editor */
        public ?string $titleEs = null,
        /** Detalles del medio (WorkDetails): { "duration": 44, "developer": "NITRO PLUS" } */
        public array $details = [],
        /** Enlaces [{ label, url }]: Wikipedia o página oficial (WorkLink) */
        public array $links = [],
        /** Para mayores de 18 según la fuente (AniList isAdult, VNDB con lanzamientos eróticos): se marca sola */
        public bool $isAdult = false,
    ) {}

    public function toArray(): array
    {
        return [
            'source'       => $this->source,
            'external_id'  => $this->externalId,
            'url'          => $this->url,
            'title'        => $this->title,
            'title_es'     => $this->titleEs,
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
            'details'      => $this->details,
            'links'        => $this->links,
            'is_adult'     => $this->isAdult,
        ];
    }
}
