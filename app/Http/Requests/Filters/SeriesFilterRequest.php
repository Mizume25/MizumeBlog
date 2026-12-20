<?php

namespace App\Http\Requests\Filters;

use Illuminate\Foundation\Http\FormRequest;

/** Buscador de la pestaña Series del taller */
class SeriesFilterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // ruta del taller (role:editor)
    }

    public function rules(): array
    {
        return ['search' => ['nullable', 'string', 'max:100']];
    }
}
