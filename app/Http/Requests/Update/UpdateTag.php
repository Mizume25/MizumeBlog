<?php

namespace App\Http\Requests\Update;

use App\Http\Requests\Concerns\ValidatesConsentTerms;
use App\Http\Requests\Concerns\ValidatesTagForm;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateTag extends FormRequest
{
    use ValidatesConsentTerms;
    use ValidatesTagForm;

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('tag'));
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name'    => ['nullable', 'array:es,en'],
            'name.es' => ['nullable', 'string', 'max:100'],
            'name.en' => ['nullable', 'string', 'max:100'],
            // Editar un tag también es aportar a la comunidad
            ...$this->communityTermsRules(),
        ];
    }
}
