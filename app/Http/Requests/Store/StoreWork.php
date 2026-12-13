<?php

namespace App\Http\Requests\Store;

use App\Http\Requests\Concerns\NamesEntityFields;
use App\Http\Requests\Concerns\ValidatesConsentTerms;
use App\Http\Requests\Concerns\ValidatesWorkForm;
use App\Http\Requests\Concerns\WarnsAboutDuplicates;
use App\Models\Work;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreWork extends FormRequest
{
    use NamesEntityFields;
    use ValidatesConsentTerms;
    use ValidatesWorkForm;
    use WarnsAboutDuplicates;

    public function authorize(): bool
    {
        return $this->user()->can('create', Work::class);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [...$this->workRules(), ...$this->duplicateRules(), ...$this->communityTermsRules()];
    }
}
