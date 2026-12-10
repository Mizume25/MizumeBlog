<?php

namespace App\Http\Requests\Update;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Aceptar o rechazar una claim (ClaimController::approve / reject).
 * Las notas son la respuesta del administrador: obligatorias al rechazar, opcionales al aceptar.
 * Solo administradores (role:admin en las rutas).
 */
class ResolveClaim extends FormRequest
{
    public const NOTES_MAX = 2000;

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'notes' => [
                $this->routeIs('panel.backoffice.claims.reject') ? 'required' : 'nullable',
                'string',
                'max:' . self::NOTES_MAX,
            ],
        ];
    }

    public function attributes(): array
    {
        return ['notes' => __('entities.claims.notes')];
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['notes' => filled($this->notes) ? trim((string) $this->notes) : null]);
    }
}
