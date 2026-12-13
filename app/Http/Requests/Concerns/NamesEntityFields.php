<?php

namespace App\Http\Requests\Concerns;

/**
 * Nombres de los campos en los mensajes de error: entities.{sección}.fields (lang/).
 * «title.es» y «authors.*» usan el de su campo («title», «authors»).
 */
trait NamesEntityFields
{
    /**
     * @param string[] $rules Claves de las reglas
     * @return array<string, string>
     */
    protected function entityAttributes(string $section, array $rules): array
    {
        $names = __("entities.{$section}.fields");

        return collect($rules)
            ->mapWithKeys(fn(string $rule) => [$rule => $names[$rule] ?? $names[strtok($rule, '.')] ?? null])
            ->filter()
            ->all();
    }
}
