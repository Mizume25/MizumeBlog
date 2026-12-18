<?php

namespace App\Http\Requests\Concerns;

use App\Models\Author;
use App\Models\Work;
use Illuminate\Validation\Validator;

/**
 * Los textos importados (ExternalReference::locked_fields, p. ej. «sinopsi.en») no los cambia ni los vacía
 * un editor, aunque los envíe a mano. El editor añade el español. Un administrador sí puede (reclamaciones).
 */
trait KeepsImportedTexts
{
    public function after(): array
    {
        return [
            function (Validator $validator) {
                $entity = $this->route('work') ?? $this->route('author');

                if (! $entity instanceof Work && ! $entity instanceof Author || $this->user()?->isAdmin()) {
                    return;
                }

                foreach ($entity->lockedFields() as $field) {
                    [$column, $locale] = explode('.', $field, 2) + [1 => null];

                    if ($locale === null || $validator->errors()->has($field)) {
                        continue;
                    }

                    $stored = $entity->getTranslation($column, $locale, false);

                    if (self::normalizeText($this->input($field)) !== self::normalizeText($stored)) {
                        $source = $entity->externalReference?->source->label() ?? '';
                        $validator->errors()->add($field, __('entities.import.locked', ['source' => $source]));
                    }
                }
            },
        ];
    }

    /** Mismo texto aunque cambien los saltos de línea (\r\n del navegador) o los espacios de los extremos */
    private static function normalizeText(mixed $text): string
    {
        return trim(str_replace("\r\n", "\n", (string) $text));
    }
}
