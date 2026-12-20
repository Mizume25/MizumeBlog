<?php

namespace App\Http\Requests\Store;

use App\Http\Requests\Concerns\ValidatesConsentTerms;
use App\Http\Requests\Concerns\ValidatesSeriesForm;
use App\Models\Series;
use Illuminate\Foundation\Http\FormRequest;

/** Nuevo universo con sus series, o una serie suelta */
class StoreSeries extends FormRequest
{
    use ValidatesConsentTerms;
    use ValidatesSeriesForm;

    public function authorize(): bool
    {
        return $this->user()->can('create', Series::class);
    }

    public function rules(): array
    {
        return [...$this->seriesRules(), ...$this->communityTermsRules()];
    }
}
