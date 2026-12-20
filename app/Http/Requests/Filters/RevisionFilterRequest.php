<?php

namespace App\Http\Requests\Filters;

use App\Enums\RevisionAction;
use App\Enums\RevisionSource;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Filtro de la lista de tickets del backoffice. Solo administradores (role:admin en las rutas).
 */
class RevisionFilterRequest extends FormRequest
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
            'search'  => ['nullable', 'string', 'max:100'],
            // Sin valor: pendientes
            'status'  => ['nullable', Rule::in(['pending', 'approved', 'all'])],
            'type'    => ['nullable', Rule::in(['work', 'author', 'tag', 'series', 'media'])],
            'action'  => ['nullable', Rule::enum(RevisionAction::class)],
            'source'  => ['nullable', Rule::enum(RevisionSource::class)],
            'flagged' => ['nullable', 'boolean'],
            'from'    => ['nullable', 'date_format:Y-m-d'],
            'to'      => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
        ];
    }
}
