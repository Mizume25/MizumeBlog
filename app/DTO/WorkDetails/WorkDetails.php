<?php

namespace App\DTO\WorkDetails;

use App\Enums\AnimeMedium;
use App\Enums\BookMedium;
use App\Enums\LightNovelMedium;
use App\Enums\WebNovelMedium;
use App\Enums\MangaMedium;
use App\Enums\MediumState;
use App\Enums\MovieMedium;
use App\Enums\VisualNovelMedium;
use App\Enums\WorkMedium;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Detalles opcionales de una obra según su medio (works.details): { "seasons": 4, "studio": "MAPPA", "state": "completed" }.
 * Igual que DETAILS_BY_MEDIUM (work-details-constants.ts).
 *
 * `duration`: minutos en una película, horas en una novela visual.
 */
class WorkDetails
{
    /** Clave del estado: sus valores son los de MediumState */
    public const string STATE = 'state';

    /** Textos libres; los demás son números enteros */
    private const array TEXTS = ['studio', 'developer'];
    public const int TEXT_MAX = 100;
    public const int NUMBER_MAX = 99999;

    /** Enums de los detalles de cada medio. */
    public static function for(WorkMedium $medium): array
    {
        return match ($medium) {
            WorkMedium::Anime        => [AnimeMedium::class, MediumState::class],
            WorkMedium::Manga        => [MangaMedium::class, MediumState::class],
            WorkMedium::NovelaLigera => [LightNovelMedium::class, MediumState::class],
            WorkMedium::NovelaVisual => [VisualNovelMedium::class, MediumState::class],
            WorkMedium::NovelaWeb    => [WebNovelMedium::class, MediumState::class],
            WorkMedium::Pelicula     => [MovieMedium::class],
            WorkMedium::Libro,
            WorkMedium::Poema,
            WorkMedium::Novela       => [BookMedium::class],
        };
    }

    /** @return string[] Claves, en el orden en que se enseñan: ["seasons", "episodes", "studio", "state"] */
    public static function fields(WorkMedium $medium): array
    {
        return collect(self::for($medium))
            ->flatMap(fn(string $enum) => $enum === MediumState::class ? [self::STATE] : array_column($enum::cases(), 'value'))
            ->all();
    }

    /** Reglas de los detalles de ese medio. Los de otro medio no se validan ni se guardan */
    public static function rules(?WorkMedium $medium): array
    {
        $rules = ['details' => ['nullable', 'array']];

        foreach ($medium ? self::fields($medium) : [] as $field) {
            $rules["details.{$field}"] = match (true) {
                $field === self::STATE               => ['nullable', Rule::enum(MediumState::class)],
                in_array($field, self::TEXTS, true)  => ['nullable', 'string', 'max:' . self::TEXT_MAX],
                default                              => ['nullable', 'integer', 'between:1,' . self::NUMBER_MAX],
            };
        }

        return $rules;
    }

    /** Solo los del medio, con valor y siempre en el mismo orden. Lo demás se descarta (Work, al guardar) */
    public static function clean(WorkMedium $medium, ?array $details): array
    {
        $clean = [];

        foreach (self::fields($medium) as $field) {
            $value = $details[$field] ?? null;

            $value = match (true) {
                $value instanceof MediumState       => $value->value,
                ! is_scalar($value)                 => null,
                $field === self::STATE              => MediumState::tryFrom((string) $value)?->value,
                in_array($field, self::TEXTS, true) => Str::limit(Str::squish((string) $value), self::TEXT_MAX, '') ?: null,
                default                             => (int) $value >= 1 ? min((int) $value, self::NUMBER_MAX) : null,
            };

            if ($value !== null) {
                $clean[$field] = $value;
            }
        }

        return $clean;
    }
}
