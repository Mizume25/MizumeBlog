<?php

namespace App\Http\Requests\Filters;

use App\Enums\ReportReason;
use App\Enums\ReportStatus;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Filtro de la lista de reportes del backoffice. Solo administradores (role:admin en las rutas).
 */
class ReportFilterRequest extends FormRequest
{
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
            'search' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::enum(ReportStatus::class)],
            'reason' => ['nullable', Rule::enum(ReportReason::class)],
            'awaiting' => ['nullable', 'boolean'],
        ];
    }
}
