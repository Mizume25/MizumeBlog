<?php

namespace App\DTO\Imported;

/** Autor de una obra importada, ya con los campos de Author. Los textos llegan en inglés. */
final readonly class ImportedAuthor
{
    public function __construct(
        /** Id en la fuente (Hardcover, AniList…) */
        public string $externalId,
        public string $name,
        public ?int $birthYear,
        public ?string $description,
    ) {}

    public function toArray(): array
    {
        return [
            'external_id' => $this->externalId,
            'name'        => $this->name,
            'birth_year'  => $this->birthYear,
            'description' => $this->description,
        ];
    }
}
