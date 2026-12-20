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
        /** El mismo nombre en el otro orden («Naotaka Hayashi»), si la fuente pone delante el apellido. Solo para encontrar repetidos */
        public ?string $alternativeName = null,
        /** Solo si la fuente lo da aparte (AniList); si no, va todo en `name` */
        public ?string $lastName = null,
    ) {}

    public function fullName(): string
    {
        return trim("{$this->name} {$this->lastName}");
    }

    public function toArray(): array
    {
        return [
            'external_id' => $this->externalId,
            'name'        => $this->fullName(),
            'birth_year'  => $this->birthYear,
            'description' => $this->description,
        ];
    }
}
