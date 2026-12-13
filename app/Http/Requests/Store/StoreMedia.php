<?php

namespace App\Http\Requests\Store;

use App\Http\Requests\Concerns\NamesEntityFields;
use App\Http\Requests\Concerns\ValidatesConsentTerms;
use App\Http\Requests\Concerns\ValidatesMediaForm;
use App\Models\Media;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Subir una imagen a la mediateca. No se pregunta de quién es: se asocia al post que la use.
 */
class StoreMedia extends FormRequest
{
    use NamesEntityFields;
    use ValidatesConsentTerms;
    use ValidatesMediaForm;

    public function authorize(): bool
    {
        return $this->user()->can('create', Media::class);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $rules = $this->mediaRules();
        $rules['image'][0] = 'required';

        return [
            ...$rules,
            ...$this->communityTermsRules(),
        ];
    }
}
