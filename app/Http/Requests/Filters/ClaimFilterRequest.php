<?php

namespace App\Http\Requests\Filters;

use App\Enums\ClaimStatus;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Filtro de la lista de claims del backoffice: nombre / email (?search=) y estado (?status=).
 * Solo administradores (role:admin en las rutas).
 */
class ClaimFilterRequest extends FormRequest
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
            'status' => ['nullable', Rule::enum(ClaimStatus::class)],
        ];
    }
}
