<?php

namespace App\Services\External\Mappers;

use App\Casts\StringList;
use App\Models\Work;

/**
 * Lo común a los mappers de las API: limpiar textos, fechas y etiquetas. Sin red ni base de datos.
 * Los límites son los de los formularios (ValidatesWorkForm, ValidatesAuthorForm, StoreTag).
 */
abstract class ApiMapper
{
    protected const int TITLE_MAX = 255;
    protected const int NAME_MAX = 150;
    protected const int TAG_MAX = 100;
    protected const int SYNONYM_MAX = 150;
    protected const int TEXT_MIN = 50;
    protected const int AUTHORS_MAX = 10;

    /** @return string[] Sin repetir (mayúsculas aparte) ni nombres que no caben en una etiqueta */
    protected static function tags(array $tags): array
    {
        return collect($tags)
            ->map(fn($tag) => trim((string) $tag))
            ->filter(fn(string $tag) => mb_strlen($tag) >= 2 && mb_strlen($tag) <= self::TAG_MAX)
            ->unique(fn(string $tag) => mb_strtolower($tag))
            ->values()
            ->all();
    }

    /** @return string[] Títulos alternativos: sin repetir, sin el título y solo los que admite el formulario */
    protected static function synonyms(array $names, string $title): array
    {
        $names = array_filter($names, fn($name) => is_string($name) && mb_strlen(trim($name)) <= self::SYNONYM_MAX);

        return collect(StringList::clean($names, PHP_INT_MAX))
            ->reject(fn(string $name) => StringList::key($name) === StringList::key($title))
            ->take(Work::MAX_SYNONYMS)
            ->values()
            ->all();
    }

    /** Texto sin el HTML que no sabemos pintar; el contenido no se toca */
    protected static function text(?string $text): ?string
    {
        if ($text === null) {
            return null;
        }

        return self::plain(html_entity_decode(strip_tags(str_ireplace(['<br>', '<br/>', '<br />'], "\n", $text)), ENT_QUOTES | ENT_HTML5));
    }

    /** Texto ya sin formato. Corto = vacío, como el formulario */
    protected static function plain(string $text): ?string
    {
        $text = trim(preg_replace("/\n{3,}/", "\n\n", str_replace("\r\n", "\n", $text)));

        return mb_strlen($text) >= self::TEXT_MIN ? $text : null;
    }

    /** Solo una fecha completa y real: nunca se inventa */
    protected static function date(?string $date): ?string
    {
        if ($date === null || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            return null;
        }

        [$year, $month, $day] = array_map('intval', explode('-', $date));

        return checkdate($month, $day, $year) ? $date : null;
    }

    protected static function year(mixed $year): ?int
    {
        return is_int($year) && $year >= -1000 && $year <= now()->year ? $year : null;
    }
}
