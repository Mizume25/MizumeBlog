<?php

namespace App\Casts;

use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * Lista simple de textos en una columna JSON (works.synonyms).
 * Se guarda sin escapar (ã, 進撃, «/»), para que la búsqueda con LIKE los encuentre tal cual.
 * Al guardar: sin espacios sobrantes, sin vacíos y sin repetidos (sin distinguir mayúsculas ni tildes).
 * Vacía = null.
 */
class StringList implements CastsAttributes
{
    public function __construct(private readonly int $max = 30) {}

    public function get(Model $model, string $key, mixed $value, array $attributes): array
    {
        return is_string($value) ? (json_decode($value, true) ?: []) : [];
    }

    public function set(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        $list = self::clean(is_array($value) ? $value : [], $this->max);

        return $list === [] ? null : json_encode($list, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    /** @return string[] */
    public static function clean(array $values, int $max = 30): array
    {
        return collect($values)
            ->filter(fn($value) => is_string($value))
            ->map(fn(string $value) => Str::squish($value))
            ->filter()
            ->unique(fn(string $value) => self::key($value))
            ->take($max)
            ->values()
            ->all();
    }

    /**
     * Clave para comparar: minúsculas y sin tildes («Titãs» = «titas»). Conserva kanji y kana:
     * Str::ascii los borraría y «進撃の巨人 2» acabaría igual que «2».
     */
    public static function key(string $value): string
    {
        $value = mb_strtolower(Str::squish($value));

        if (class_exists(\Normalizer::class) && ($decomposed = \Normalizer::normalize($value, \Normalizer::FORM_D)) !== false) {
            $value = preg_replace('/\p{Mn}+/u', '', $decomposed);
        }

        return $value;
    }
}
