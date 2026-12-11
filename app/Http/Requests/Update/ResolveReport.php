<?php

namespace App\Http\Requests\Update;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Cerrar un reporte (Admin\ReportController::resolve / reject).
 * Las notas dicen qué se ha hecho: obligatorias al rechazar, opcionales al darlo por resuelto.
 * Solo administradores (role:admin en las rutas).
 */
class ResolveReport extends FormRequest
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
                $this->routeIs('panel.backoffice.reports.reject') ? 'required' : 'nullable',
                'string',
                'max:' . self::NOTES_MAX,
            ],
        ];
    }

    public function attributes(): array
    {
        return ['notes' => __('entities.reports.notes')];
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['notes' => filled($this->notes) ? trim((string) $this->notes) : null]);
    }
}
