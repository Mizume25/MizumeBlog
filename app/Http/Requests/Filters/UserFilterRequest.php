<?php

namespace App\Http\Requests\Filters;

use App\Enums\UserRole;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Filtro de la tabla de usuarios del backoffice: nombre / email (?search=) y rol (?role=).
 * Solo administradores (role:admin en las rutas).
 */
class UserFilterRequest extends FormRequest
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
            'role'   => ['nullable', Rule::enum(UserRole::class)],
        ];
    }
}
