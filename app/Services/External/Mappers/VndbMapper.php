<?php

namespace App\Services\External\Mappers;

use App\DTO\Imported\ImportedAuthor;
use App\DTO\Imported\ImportedWork;
use App\DTO\Vndb\VndbWork;
use App\Enums\ExternalSource;
use App\Enums\MediumState;
use App\Enums\WorkCategory;
use App\Enums\WorkMedium;
use App\Services\External\Api\Vndb;
use Illuminate\Support\Str;

/** De VNDB a MizumeBlog. Sin red ni base de datos: se prueba con respuestas de ejemplo. */
final class VndbMapper extends ApiMapper
{
    private const int MAX_TAGS = 5;
    /** Portada: media de votos de 0 a 2. Desde aquí no se usa */
    private const float IMAGE_LIMIT = 0.5;

    public static function toImported(VndbWork $novel): ImportedWork
    {
        $title = self::title($novel->titles, $novel->title);

        return new ImportedWork(
            source: ExternalSource::Vndb->label(),
            externalId: $novel->id,
            url: self::url($novel->id),
            title: $title,
            sinopsi: self::description($novel->description),
            publishDate: self::date($novel->released),
            category: WorkCategory::AnimeManga,
            medium: WorkMedium::NovelaVisual,
            authors: self::authors($novel),
            tags: self::novelTags($novel->tags),
            synonyms: self::synonyms([
                $novel->title,
                $novel->altTitle,
                ...$novel->aliases,
                ...array_column($novel->titles, 'title'),
                ...array_column($novel->titles, 'latin'),
            ], $title),
            cover: self::cover($novel->image, 'url'),
            titleEs: self::spanishTitle($novel->titles),
            details: self::details($novel),
            links: self::links($novel->links),
            isAdult: $novel->isAdult,
        );
    }

    /** Un resultado de search(), lo justo para elegir. Con las mismas claves que los de Hardcover */
    public static function searchResult(array $novel): array
    {
        return [
            'id'      => $novel['id'],
            'title'   => self::title($novel['titles'] ?? [], $novel['title'] ?? ''),
            'authors' => array_slice(array_column($novel['developers'] ?? [], 'name'), 0, 3),
            'year'    => preg_match('/^\d{4}/', $novel['released'] ?? '', $year) === 1 ? (int) $year[0] : null,
            'cover'   => self::cover($novel['image'] ?? null, 'thumbnail'),
            'url'     => self::url($novel['id']),
        ];
    }

    private static function url(string $id): string
    {
        return ExternalSource::Vndb->site() . $id;
    }

    /** En inglés; si no hay, el suyo en alfabeto latino */
    private static function title(array $titles, string $original): string
    {
        $english = collect($titles)->firstWhere('lang', 'en')['title'] ?? null;

        return Str::limit(trim($english ?: $original), self::TITLE_MAX, '');
    }

    /** Solo el oficial: el de una traducción de aficionados queda como título alternativo */
    private static function spanishTitle(array $titles): ?string
    {
        $spanish = collect($titles)->first(fn(array $title) => ($title['lang'] ?? null) === 'es' && ($title['official'] ?? false));

        return filled($spanish['title'] ?? null) ? Str::limit(trim($spanish['title']), self::TITLE_MAX, '') : null;
    }

    /**
     * Guionistas de la versión original, sin ayudantes; si no hay, los estudios. Si tampoco, los pone el editor.
     *
     * @return ImportedAuthor[]
     */
    private static function authors(VndbWork $novel): array
    {
        $writers = collect($novel->staff)->filter(fn(array $person) => ($person['role'] ?? null) === 'scenario'
            && ($person['eid'] ?? null) === null                              // null = la original, no una traducción
            && ! preg_match('/assist/i', $person['note'] ?? ''));

        return ($writers->isNotEmpty() ? $writers : collect($novel->developers))
            ->filter(fn(array $author) => filled($author['name'] ?? null))
            ->unique('id')
            ->take(self::AUTHORS_MAX)
            ->map(fn(array $author) => new ImportedAuthor(
                externalId: $author['id'],
                name: Str::limit(trim($author['name']), self::NAME_MAX, ''),
                birthYear: null,                                              // VNDB no lo da
                description: self::description($author['description'] ?? null),
                alternativeName: str_starts_with($author['id'], 's') ? self::reversed($author['name']) : null,
            ))
            ->values()
            ->all();
    }

    /** VNDB escribe primero el apellido: «Hayashi Naotaka» → «Naotaka Hayashi». Con una o más de dos palabras no se adivina */
    private static function reversed(string $name): ?string
    {
        $words = preg_split('/\s+/', trim($name));

        return count($words) === 2 ? "{$words[1]} {$words[0]}" : null;
    }

    /** @return string[] Las mejor valoradas sobre el contenido: sin las eróticas, las falsas ni las que destripan la historia */
    private static function novelTags(array $tags): array
    {
        $names = collect($tags)
            ->filter(fn(array $tag) => ($tag['category'] ?? null) === 'cont'
                && ($tag['spoiler'] ?? 1) === 0
                && ($tag['lie'] ?? true) === false)
            ->sortByDesc('rating')
            ->pluck('name')
            ->all();

        return array_slice(self::tags($names), 0, self::MAX_TAGS);
    }

    /** Duración en horas, estudios y estado (WorkDetails) */
    private static function details(VndbWork $novel): array
    {
        return array_filter([
            'duration'  => $novel->minutes ? max(1, (int) round($novel->minutes / 60)) : null,
            'developer' => implode(', ', array_column($novel->developers, 'name')),
            'state'     => match ($novel->devStatus) {
                0       => MediumState::Completed->value,
                1       => MediumState::Ongoing->value,
                2       => MediumState::Cancelled->value,
                default => null,
            },
        ]);
    }

    /** Solo Wikipedia en español o inglés: tiendas y otras bases de datos no son páginas oficiales */
    private static function links(array $links): array
    {
        return collect($links)
            ->whereIn('name', ['eswiki', 'enwiki'])
            ->map(fn(array $link) => ['label' => $link['label'], 'url' => $link['url']])
            ->values()
            ->all();
    }

    /** Solo de su servidor y si sus lectores la han votado como apta. Si no, sin portada: la sube el editor */
    private static function cover(?array $image, string $size): ?string
    {
        $url = $image[$size] ?? null;

        return $url !== null
            && in_array(parse_url($url, PHP_URL_HOST), Vndb::COVER_HOSTS, true)
            && ($image['votecount'] ?? 0) > 0
            && ($image['sexual'] ?? 2) < self::IMAGE_LIMIT
            && ($image['violence'] ?? 2) < self::IMAGE_LIMIT
                ? $url
                : null;
    }

    /**
     * Quita los códigos y deja su texto, con la fuente que citen («[From Steam]»).
     * Lo que va dentro de [spoiler] se borra entero, también si no está cerrado.
     */
    private static function description(?string $text): ?string
    {
        if ($text === null) {
            return null;
        }

        $text = preg_replace('/\[spoiler\].*?(\[\/spoiler\]|$)/is', '', $text);
        $text = preg_replace('/\[\/?(?:b|i|u|s|raw|code|quote|spoiler|url)(?:=[^\]]*)?\]/i', '', $text);

        return self::plain($text);
    }
}
