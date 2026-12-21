<?php

namespace App\Http\Requests\Concerns;

use App\Models\Media;

/**
 * Reglas comunes de StoreMedia y UpdateMedia. Límites = MediaEditSchema (types/schemas.ts).
 */
trait ValidatesMediaForm
{
    protected function mediaRules(): array
    {
        return [
            'image'  => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'extensions:jpg,jpeg,png,webp', 'max:5120', 'safe_image'],
            'name'   => ['nullable', 'string', 'max:255'],
            'alt'    => ['nullable', 'array:es,en'],
            'alt.es' => ['nullable', 'string', 'max:255'],
            'alt.en' => ['nullable', 'string', 'max:255'],
            ...Media::creditRules(),
        ];
    }

    public function attributes(): array
    {
        return $this->entityAttributes('media', array_keys($this->mediaRules()));
    }
}
