<?php

namespace App\Services\External\Mappers;

use App\DTO\HardCover\HardCoverCategory;
use App\DTO\HardCover\HardCoverWork;
use App\DTO\Imported\ImportedAuthor;
use App\DTO\Imported\ImportedWork;
use App\Enums\WorkCategory;
use App\Enums\WorkMedium;
use Illuminate\Support\Str;

/**
 * De Hardcover a MizumeBlog. Sin red ni base de datos: se prueba con respuestas de ejemplo.
 * Los límites son los de los formularios (ValidatesWorkForm, ValidatesAuthorForm, StoreTag).
 */
final class HardCoverMapper
{
    private const string SOURCE = 'Hardcover';
    private const string BOOK_URL = 'https://hardcover.app/id/book/';

    private const int TITLE_MAX = 255;
    private const int NAME_MAX = 150;
    private const int TAG_MAX = 100;
    private const int TEXT_MIN = 50;
    private const int AUTHORS_MAX = 10;

    public static function toImported(HardCoverWork $book): ImportedWork
    {
        [$category, $medium] = self::medium($book->category);

        return new ImportedWork(
            source: self::SOURCE,
            externalId: (string) $book->id,
            url: self::BOOK_URL . $book->id,
            title: Str::limit(trim($book->title), self::TITLE_MAX, ''),
            sinopsi: self::text($book->sinopsi),
            publishDate: self::date($book->releaseDate),
            category: $category,
            medium: $medium,
            authors: self::authors($book->authors),
            tags: self::tags($book->tags),
            synonyms: $book->synonyms,
            cover: $book->cover,
            contentWarnings: self::tags($book->contentWarnings),
            isVolume: self::isVolume($book),
        );
    }

    /**
     * Hardcover guarda el manga y las novelas ligeras por tomos («Overlord, Vol. 1»). Se avisa al editor,
     * sin bloquear: la serie se añade a mano (o desde AniList, cuando exista).
     */
    private static function isVolume(HardCoverWork $book): bool
    {
        return $book->category === HardCoverCategory::LightNovel
            || preg_match('/\b(vol(ume)?\.?|tomo|band|t\.)\s*\d+/iu', $book->title) === 1;
    }

    /** Un resultado de search(), lo justo para elegir: ['hits'][n]['document'] */
    public static function searchResult(array $document): array
    {
        return [
            'id'      => (int) $document['id'],
            'title'   => $document['title'] ?? '',
            'authors' => array_values($document['author_names'] ?? []),
            'year'    => $document['release_year'] ?? null,
            'cover'   => $document['image']['url'] ?? null,
            'url'     => self::BOOK_URL . $document['id'],
        ];
    }

    /** Tipo de Hardcover → categoría y medio. Los que no encajan los elige el editor (hardcover.md, punto 7) */
    private static function medium(?HardCoverCategory $category): array
    {
        return match ($category) {
            HardCoverCategory::Book, HardCoverCategory::Collection => [WorkCategory::Literatura, WorkMedium::Libro],
            HardCoverCategory::Novella    => [WorkCategory::Literatura, WorkMedium::Novela],
            HardCoverCategory::Poetry     => [WorkCategory::Literatura, WorkMedium::Poema],
            HardCoverCategory::LightNovel => [WorkCategory::AnimeManga, WorkMedium::NovelaLigera],
            default                       => [null, null],
        };
    }

    /** @return ImportedAuthor[] Sin repetir y con nombre. El seudónimo con el que firma, tal cual */
    private static function authors(array $authors): array
    {
        return collect($authors)
            ->filter(fn(array $author) => filled($author['name'] ?? null))
            ->unique('id')
            ->take(self::AUTHORS_MAX)
            ->map(fn(array $author) => new ImportedAuthor(
                externalId: (string) $author['id'],
                name: Str::limit(trim($author['name']), self::NAME_MAX, ''),
                birthYear: self::year($author['born_year'] ?? null),
                description: self::text($author['bio'] ?? null),
            ))
            ->values()
            ->all();
    }

    /** @return string[] Sin repetir (mayúsculas aparte) ni nombres que no caben en una etiqueta */
    private static function tags(array $tags): array
    {
        return collect($tags)
            ->map(fn($tag) => trim((string) $tag))
            ->filter(fn(string $tag) => mb_strlen($tag) >= 2 && mb_strlen($tag) <= self::TAG_MAX)
            ->unique(fn(string $tag) => mb_strtolower($tag))
            ->values()
            ->all();
    }

    /** Texto sin el HTML que no sabemos pintar; el contenido no se toca. Corto = vacío, como el formulario */
    private static function text(?string $text): ?string
    {
        if ($text === null) {
            return null;
        }

        $text = html_entity_decode(strip_tags(str_ireplace(['<br>', '<br/>', '<br />'], "\n", $text)), ENT_QUOTES | ENT_HTML5);
        $text = trim(preg_replace("/\n{3,}/", "\n\n", str_replace("\r\n", "\n", $text)));

        return mb_strlen($text) >= self::TEXT_MIN ? $text : null;
    }

    /** Solo una fecha completa y real: nunca se inventa */
    private static function date(?string $date): ?string
    {
        if ($date === null || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            return null;
        }

        [$year, $month, $day] = array_map('intval', explode('-', $date));

        return checkdate($month, $day, $year) ? $date : null;
    }

    private static function year(mixed $year): ?int
    {
        return is_int($year) && $year >= -1000 && $year <= now()->year ? $year : null;
    }
}
