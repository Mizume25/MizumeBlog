<?php

namespace App\Http\Requests\Concerns;

use App\Casts\StringList;
use App\Models\Series;
use Closure;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Reglas comunes de StoreSeries y UpdateSeries. Límites = SeriesSchema (types/schemas.ts).
 */
trait ValidatesSeriesForm
{
    protected function seriesRules(): array
    {
        $name = ['string', 'min:' . Series::NAME_MIN, 'max:' . Series::NAME_MAX];
        $cover = ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'extensions:jpg,jpeg,png,webp', 'max:5120', 'safe_image'];

        return [
            // Vacío: una serie suelta. Con nombre: un universo que contiene las series
            'universe'         => ['nullable', ...$name],
            'universe_cover'   => $cover,
            'series'           => ['required', 'array', 'list', 'min:1', 'max:' . Series::MAX_SERIES, function (string $attribute, mixed $value, Closure $fail) {
                if (blank($this->input('universe')) && is_array($value) && count($value) > 1) {
                    $fail(__('entities.series.needs_universe'));
                }
            }],
            'series.*.id'      => ['nullable', 'integer', 'distinct', Rule::exists('series', 'id')->withoutTrashed()],
            'series.*.name'    => ['required', ...$name],
            'series.*.cover'   => $cover,
            // Puede ir vacía: las obras también se enlazan desde su propio formulario
            'series.*.works'   => ['nullable', 'array', 'max:' . Series::MAX_WORKS],
            'series.*.works.*' => ['integer', 'distinct', Rule::exists('works', 'id')->withoutTrashed()],
        ];
    }

    public function attributes(): array
    {
        $names = __('entities.series.fields');

        return [
            'universe'         => $names['universe'],
            'universe_cover'   => $names['cover'],
            'series'           => $names['series'],
            'series.*.name'    => $names['name'],
            'series.*.cover'   => $names['cover'],
            'series.*.works'   => $names['works'],
            'series.*.works.*' => $names['works'],
        ];
    }

    /** Lo que se edita, ya sea el universo o una serie suelta; null al crear */
    protected function edited(): ?Series
    {
        return null;
    }

    public function after(): array
    {
        return [fn(Validator $validator) => $validator->errors()->isEmpty() && $this->checkSeries($validator)];
    }

    /** Nombres sin repetir y solo series que se pueden mover aquí: ni universos ni las de otro universo */
    private function checkSeries(Validator $validator): void
    {
        $root = $this->edited();
        $rootIsUniverse = (bool) $root?->children()->exists();
        $used = [];

        $check = function (string $field, string $name, ?int $id) use ($validator, &$used) {
            $key = StringList::key($name);

            if (in_array($key, $used, true) || Series::named($name)->whereKeyNot($id)->exists()) {
                $validator->errors()->add($field, __('entities.series.exists'));
            }

            $used[] = $key;
        };

        if (filled($this->input('universe'))) {
            $check('universe', $this->input('universe'), $rootIsUniverse ? $root->id : null);
        }

        $existing = Series::with('parent:id')->withCount('children')->findMany(array_filter(array_column($this->input('series'), 'id')))->keyBy('id');

        foreach ($this->input('series') as $index => $item) {
            $series = $existing->get($item['id'] ?? null);

            if ($series && ($series->children_count > 0 || ($series->parent && $series->parent->id !== $root?->id))) {
                $validator->errors()->add("series.{$index}.name", __('entities.series.not_movable'));
                continue;
            }

            $check("series.{$index}.name", $item['name'], $series?->id);
        }
    }
}
