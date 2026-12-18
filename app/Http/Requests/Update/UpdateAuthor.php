<?php

namespace App\Http\Requests\Update;

use App\Http\Requests\Concerns\KeepsImportedTexts;
use App\Http\Requests\Concerns\NamesEntityFields;
use App\Http\Requests\Concerns\ValidatesConsentTerms;
use App\Http\Requests\Concerns\ValidatesAuthorForm;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateAuthor extends FormRequest
{
    use NamesEntityFields;
    use ValidatesConsentTerms;
    use ValidatesAuthorForm;
    use KeepsImportedTexts;

    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('author'));
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [...$this->authorRules(), ...$this->communityTermsRules()];
    }
}
