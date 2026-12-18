<?php

namespace App\Http\Requests\Update;

use App\Http\Requests\Concerns\KeepsImportedTexts;
use App\Http\Requests\Concerns\NamesEntityFields;
use App\Http\Requests\Concerns\ValidatesConsentTerms;
use App\Http\Requests\Concerns\ValidatesWorkForm;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateWork extends FormRequest
{
    use NamesEntityFields;
    use ValidatesConsentTerms;
    use ValidatesWorkForm;
    use KeepsImportedTexts;

    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('work'));
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [...$this->workRules(), ...$this->communityTermsRules()];
    }
}
