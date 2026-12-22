<?php

namespace App\Http\Requests\Concerns;

use App\DTO\WorkDetails\WorkDetails;
use App\DTO\WorkLink\WorkLink;
use App\Enums\WorkCategory;
use App\Enums\WorkMedium;
use App\Models\Series;
use App\Models\Work;
use Closure;
use Illuminate\Validation\Rule;

/**
 * Reglas comunes de StoreWork y UpdateWork. Límites = WorkSchema (types/schemas.ts).
 * status, created_by y home_at no se aceptan nunca desde el formulario.
 */
trait ValidatesWorkForm
{
    protected function workRules(): array
    {
        return [
            // Traducible { es, en }: al menos un idioma
            'title'        => ['required', 'array:es,en'],
            'title.es'     => ['nullable', 'required_without:title.en', 'string', 'min:2', 'max:255'],
            'title.en'     => ['nullable', 'required_without:title.es', 'string', 'min:2', 'max:255'],
            // Un solo valor, siempre la forma inglesa (AOT)
            'abbreviation' => ['nullable', 'string', 'min:2', 'max:15'],
            // Títulos alternativos, sin idioma. Repetidos y vacíos los limpia Work al guardar
            'synonyms'     => ['nullable', 'array', 'max:' . Work::MAX_SYNONYMS],
            // nullable: los vacíos llegan como null (ConvertEmptyStringsToNull) y el cast los descarta
            'synonyms.*'   => ['nullable', 'string', 'max:150'],
            'category'     => ['required', Rule::enum(WorkCategory::class)],
            'medium'       => ['required', Rule::enum(WorkMedium::class)],
            'publish_date' => ['nullable', 'date_format:Y-m-d'],
            // Una que ya existe y que no sea un universo. Se crean en el taller (SeriesController)
            'series_id'    => ['nullable', 'integer', function (string $attribute, mixed $value, Closure $fail) {
                if (Series::withoutChildren()->whereKey($value)->doesntExist()) {
                    $fail(__('validation.exists', ['attribute' => __('entities.works.fields.series_id')]));
                }
            }],
            // Opcionales: solo los detalles del medio elegido
            ...WorkDetails::rules(WorkMedium::tryFrom((string) $this->input('medium'))),
            'links'         => ['nullable', 'array', 'list', 'max:' . WorkLink::MAX],
            'links.*.label' => ['required', 'string', 'max:' . WorkLink::LABEL_MAX],
            // Solo https: nunca «http:» ni «javascript:»
            'links.*.url'   => ['required', 'string', 'max:' . WorkLink::URL_MAX, 'url:https', 'distinct'],
            'sinopsi'      => ['nullable', 'array:es,en'],
            'sinopsi.es'   => ['nullable', 'string', 'min:50'],
            'sinopsi.en'   => ['nullable', 'string', 'min:50'],
            'authors'      => ['required', 'array', 'min:1', 'max:10'],
            'authors.*'    => ['integer', 'distinct', Rule::exists('authors', 'id')->withoutTrashed()],
            'tags'         => ['required', 'array', 'min:1', 'max:10'],
            'tags.*'       => ['integer', 'distinct', Rule::exists('tags', 'id')->withoutTrashed()],
            // Obra para mayores de 18. Desmarcarla solo puede un administrador (Admin\WorkController::save)
            'is_adult'     => ['nullable', 'boolean'],
            'cover'        => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'extensions:jpg,jpeg,png,webp', 'max:5120', 'safe_image'],
        ];
    }

    public function attributes(): array
    {
        return $this->entityAttributes('works', array_keys($this->workRules()));
    }

    /** @return string[] Títulos de las obras que podrían ser la misma */
    protected function duplicateNames(): array
    {
        $medium = WorkMedium::tryFrom((string) $this->input('medium'));

        return collect($this->input('title'))
            ->filter(fn($title) => is_string($title) && filled($title))
            ->flatMap(fn(string $title) => Work::possibleDuplicates($title, $this->input('abbreviation'), (array) $this->input('synonyms', []), $medium)->limit(5)->get())
            ->unique('id')
            // Una obra para adultos que no puede ver: se avisa sin decir su título
            ->map(fn(Work $work) => $work->is_adult && ! $this->user()->canSeeAdultContent()
                ? __('entities.works.hidden_duplicate')
                : $this->duplicateName($work))
            ->values()
            ->all();
    }
}
