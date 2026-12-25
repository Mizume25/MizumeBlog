<?php

namespace App\Http\Requests\Store;

use App\Models\Tag;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use App\Http\Requests\Concerns\ValidatesConsentTerms;
use App\Http\Requests\Concerns\ValidatesTagForm;

class StoreTag extends FormRequest
{
    use ValidatesConsentTerms;
    use ValidatesTagForm;

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->can('create', Tag::class);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name'    => ['required', 'array:es,en'],
            'name.es' => ['required', 'string', 'max:100'],
            'name.en' => ['required', 'string', 'max:100'],
            ...$this->communityTermsRules(),
        ];
    }
}
