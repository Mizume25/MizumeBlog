<?php

namespace App\Models\Concerns;

use App\Models\ExternalReference;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Relations\MorphOne;

/**
 * Obras y autores importados de una API (ExternalReference).
 * Los textos importados (locked_fields) solo los cambia un administrador: UpdateWork / UpdateAuthor.
 */
trait HasExternalReferences
{
    public static function bootHasExternalReferences(): void
    {
        // En la papelera se conserva; al borrarla para siempre, se va con ella
        static::forceDeleted(fn($model) => $model->externalReferences()->delete());
    }

    public function externalReferences(): MorphMany
    {
        return $this->morphMany(ExternalReference::class, 'referenceable');
    }

    /** La primera fuente: de la que se importó */
    public function externalReference(): MorphOne
    {
        return $this->morphOne(ExternalReference::class, 'referenceable')->oldestOfMany();
    }

    /**
     * Para el formulario de edición: textos bloqueados y de dónde vienen. Un administrador los edita.
     *
     * @return array{fields: string[], source: string, url: string|null}|null
     */
    public function importedTexts(?\App\Models\User $user): ?array
    {
        $reference = $this->externalReference;

        if (! $reference || $user?->isAdmin() || $this->lockedFields() === []) {
            return null;
        }

        return ['fields' => $this->lockedFields(), 'source' => $reference->source->label(), 'url' => $reference->url];
    }

    /** @return string[] ["sinopsi.en"] */
    public function lockedFields(): array
    {
        return $this->externalReferences
            ->flatMap(fn(ExternalReference $reference) => $reference->locked_fields ?? [])
            ->unique()
            ->values()
            ->all();
    }
}
