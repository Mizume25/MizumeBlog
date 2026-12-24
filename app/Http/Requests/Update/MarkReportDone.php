<?php

namespace App\Http\Requests\Update;

use App\Models\Report;
use Illuminate\Foundation\Http\FormRequest;

/** «Ya lo he corregido» (Taller › Reportes): solo el dueño de un post reportado */
class MarkReportDone extends FormRequest
{
    public function authorize(): bool
    {
        /** @var Report $report */
        $report = $this->route('report');

        return $report->posts()->withTrashed()->where('user_id', $this->user()->id)->exists();
    }

    public function rules(): array
    {
        return [];
    }
}
