<?php

namespace App\Casts;

use App\DTO\WorkLink\WorkLink;
use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;

/**
 * Enlaces de una obra (works.links): WorkLink[] ↔ [{ label, url }]. Sin repetir, 5 como mucho. Vacía = null.
 * Al leer también se comprueba cada uno: solo https.
 */
class WorkLinks implements CastsAttributes
{
    /** @return WorkLink[] */
    public function get(Model $model, string $key, mixed $value, array $attributes): array
    {
        return self::clean(is_string($value) ? (json_decode($value, true) ?: []) : []);
    }

    public function set(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        $links = self::clean(is_array($value) ? $value : []);

        return $links === [] ? null : json_encode($links, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    /** @return WorkLink[] */
    public static function clean(array $links): array
    {
        return collect($links)
            ->map(fn($link) => WorkLink::from($link))
            ->filter()
            ->unique(fn(WorkLink $link) => $link->url)
            ->take(WorkLink::MAX)
            ->values()
            ->all();
    }
}
