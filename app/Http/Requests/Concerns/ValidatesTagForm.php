<?php

namespace App\Http\Requests\Concerns;

use App\Models\Tag;
use Illuminate\Validation\Validator;

/**
 * Nombre de las etiquetas, al crear y al editar: se guarda con un formato único (Tag::formatName) y no se
 * admite si ya lo tiene otra, en cualquier idioma y también en la papelera (Tag::scopeNamed).
 */
trait ValidatesTagForm
{
    protected function prepareForValidation(): void
    {
        if (is_array($this->input('name'))) {
            $this->merge(['name' => array_map(
                fn(mixed $name) => is_string($name) ? Tag::formatName($name) : $name,
                $this->input('name'),
            )]);
        }
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $current = $this->route('tag');

            foreach (array_filter($this->input('name') ?? []) as $locale => $name) {
                // Al editar, solo lo que cambia: lo ya guardado no impide corregir el otro idioma
                if ($current && Tag::nameKey($current->getTranslation('name', $locale, false)) === Tag::nameKey($name)) {
                    continue;
                }

                $existing = Tag::withTrashed()->named($name)->when($current, fn($q) => $q->whereKeyNot($current->getKey()))->first();

                if ($existing) {
                    $validator->errors()->add("name.{$locale}", __($existing->trashed() ? 'entities.tags.exists_trashed' : 'entities.tags.exists', [
                        'name' => $existing->name,
                    ]));
                }
            }
        });
    }
}
