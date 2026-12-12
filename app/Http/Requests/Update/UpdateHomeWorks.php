<?php

namespace App\Http\Requests\Update;

use App\Models\ScheduledTask;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/**
 * Guardado manual de la home: ids de las obras destacadas en su orden.
 * Lista vacía = la home se queda sin obras.
 */
class UpdateHomeWorks extends FormRequest
{
    public function authorize(): bool
    {
        return true; // ruta solo para administradores (role:admin)
    }

    public function rules(): array
    {
        return [
            'works'   => ['present', 'array'],
            'works.*' => ['integer', 'distinct', 'exists:works,id'],
        ];
    }

    /** En automático la home la gestiona el sistema: no se puede guardar a mano */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                if (ScheduledTask::isBooted(ScheduledTask::HOME_WORKS)) {
                    $validator->errors()->add('works', __('entities.home.locked'));
                }
            },
        ];
    }
}
