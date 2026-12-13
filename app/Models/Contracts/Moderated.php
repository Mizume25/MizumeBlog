<?php

namespace App\Models\Contracts;

use App\Models\EntityRevision;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/**
 * Contenido de la comunidad cuyos cambios pasan por RevisionService: Work, Author, Tag y Media
 * (solo portadas y fotos de autor). Los cambios se aplican siempre al momento: "pendiente" solo
 * significa que un administrador aún no los ha mirado y la ficha enseña el aviso «sin moderar».
 *
 * @mixin \Illuminate\Database\Eloquent\Model
 */
interface Moderated
{
    /** @return MorphMany<EntityRevision, \Illuminate\Database\Eloquent\Model> */
    public function revisions(): MorphMany;

    /**
     * Foto de la ficha para comparar antes y después: { "sinopsi.en": "...", "authors": [1, 2], "cover": {...} }
     *
     * @return array<string, mixed>
     */
    public function revisionState(): array;

    /** Nombre para los tickets, en el idioma actual */
    public function revisionName(): string;

    /** Colección de su única imagen (cover / profile), o null si no tiene */
    public function revisionImage(): ?string;

    public function isVerified(): bool;

    public function markAsVerified(): bool;

    public function markAsPending(): bool;
}
