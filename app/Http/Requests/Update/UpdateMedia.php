<?php

namespace App\Http\Requests\Update;

use App\Http\Requests\Concerns\NamesEntityFields;
use App\Http\Requests\Concerns\ValidatesConsentTerms;
use App\Http\Requests\Concerns\ValidatesMediaForm;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateMedia extends FormRequest
{
    use NamesEntityFields;
    use ValidatesConsentTerms;
    use ValidatesMediaForm;

    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('media'));
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [...$this->mediaRules(), ...$this->communityTermsRules()];
    }
}
