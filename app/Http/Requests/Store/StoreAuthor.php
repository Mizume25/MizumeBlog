<?php

namespace App\Http\Requests\Store;

use App\Http\Requests\Concerns\NamesEntityFields;
use App\Http\Requests\Concerns\ValidatesConsentTerms;
use App\Http\Requests\Concerns\ValidatesAuthorForm;
use App\Http\Requests\Concerns\WarnsAboutDuplicates;
use App\Models\Author;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreAuthor extends FormRequest
{
    use NamesEntityFields;
    use ValidatesConsentTerms;
    use ValidatesAuthorForm;
    use WarnsAboutDuplicates;

    public function authorize(): bool
    {
        return $this->user()->can('create', Author::class);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [...$this->authorRules(), ...$this->duplicateRules(), ...$this->communityTermsRules()];
    }
}
