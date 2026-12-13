<?php

namespace App\Http\Requests\Concerns;

use App\Models\Contracts\Moderated;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Validator;

/**
 * Al crear una ficha: si se parece a otra (también de la papelera), no se guarda hasta que el usuario
 * confirme que no es la misma. El error sale en `confirm_duplicate`, la casilla que enseña el formulario.
 */
trait WarnsAboutDuplicates
{
    /** @return string[] */
    abstract protected function duplicateNames(): array;

    protected function duplicateRules(): array
    {
        return ['confirm_duplicate' => ['nullable', 'boolean']];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            // Con otros errores aún no toca: primero que los datos sean válidos
            if ($validator->errors()->isNotEmpty() || $this->boolean('confirm_duplicate')) {
                return;
            }

            $names = $this->duplicateNames();

            if ($names !== []) {
                $validator->errors()->add('confirm_duplicate', trans_choice('entities.duplicates', count($names), [
                    'names' => implode(', ', $names),
                ]));
            }
        });
    }

    protected function duplicateName(Model&Moderated $entity): string
    {
        return "«{$entity->revisionName()}»" . ($entity->trashed() ? ' ' . __('entities.in_trash') : '');
    }
}
