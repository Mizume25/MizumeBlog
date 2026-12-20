<?php

namespace App\Http\Requests\Update;

use App\Http\Requests\Concerns\ValidatesConsentTerms;
use App\Http\Requests\Concerns\ValidatesSeriesForm;
use App\Models\Series;
use Illuminate\Foundation\Http\FormRequest;

class UpdateSeries extends FormRequest
{
    use ValidatesConsentTerms;
    use ValidatesSeriesForm;

    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('series'));
    }

    public function rules(): array
    {
        return [...$this->seriesRules(), ...$this->communityTermsRules()];
    }

    protected function edited(): Series
    {
        return $this->route('series');
    }
}
