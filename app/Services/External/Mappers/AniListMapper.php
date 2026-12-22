<?php

namespace App\Services\External\Mappers;

use App\DTO\AniList\AniListWork;
use App\DTO\Imported\ImportedAuthor;
use App\DTO\Imported\ImportedWork;
use App\DTO\WorkLink\WorkLink;
use App\Enums\ExternalSource;
use App\Enums\MediumState;
use App\Enums\WorkCategory;
use App\Enums\WorkMedium;
use App\Services\External\Api\AniList;
use Illuminate\Support\Str;

/** De AniList a MizumeBlog. Sin red ni base de datos: se prueba con respuestas de ejemplo. */
final class AniListMapper extends ApiMapper
{
    private const int MAX_TAGS = 5;
    /** Relevancia mínima de una etiqueta (0-100) */
    private const int TAG_RANK = 60;

    /** Papeles que son autoría, por orden. «Story & Art (vols 1-41)» cuenta como «Story & Art» */
    private const array AUTHOR_ROLES = ['Story & Art', 'Story', 'Art', 'Original Creator', 'Original Story'];
    /** En un anime original, sin ninguno de los anteriores */
    private const string DIRECTOR = 'Director';

    public static function toImported(AniListWork $media): ImportedWork
    {
        $title = self::title($media->titles);
        $medium = self::medium($media->type, $media->format);

        return new ImportedWork(
            source: ExternalSource::AniList->label(),
            externalId: (string) $media->id,
            url: self::url($media->id, $media->type, $media->url),
            title: $title,
            sinopsi: self::description($media->description),
            publishDate: self::startDate($media->startDate),
            category: WorkCategory::AnimeManga,
            medium: $medium,
            authors: self::authors($media->staff),
            tags: self::mediaTags($media),
            synonyms: self::synonyms([
                $media->titles['romaji'] ?? null,
                $media->titles['native'] ?? null,
                ...$media->synonyms,
            ], $title),
            cover: self::cover($media->cover),
            details: self::details($media, $medium),
            links: self::links($media->links),
            isAdult: $media->isAdult,
        );
    }

    /**
     * Un resultado de search(), lo justo para elegir. Además de las claves comunes lleva su medio:
     * el manga, el anime y la película de una historia suelen tener el mismo título.
     */
    public static function searchResult(array $media): array
    {
        return [
            'id'      => $media['id'],
            'title'   => self::title($media['title'] ?? []),
            'authors' => array_slice(array_map(fn(ImportedAuthor $author) => $author->fullName(), self::authors($media['staff']['edges'] ?? [])), 0, 3),
            'year'    => $media['startDate']['year'] ?? null,
            'cover'   => self::cover($media['coverImage']['large'] ?? null),
            'url'     => self::url($media['id'], $media['type'] ?? null, $media['siteUrl'] ?? null),
            'medium'  => self::medium($media['type'] ?? null, $media['format'] ?? null)->value,
            'is_adult' => (bool) ($media['isAdult'] ?? false),
        ];
    }

    private static function url(int $id, ?string $type, ?string $url): string
    {
        $site = ExternalSource::AniList->site();

        return $url !== null && str_starts_with($url, $site) ? $url : $site . strtolower($type ?? AniList::ANIME) . '/' . $id;
    }

    private static function title(array $titles): string
    {
        return Str::limit(trim(($titles['english'] ?? null) ?: ($titles['romaji'] ?? null) ?: ($titles['native'] ?? '')), self::TITLE_MAX, '');
    }

    /** Lo propone el formato; el editor puede cambiarlo */
    private static function medium(?string $type, ?string $format): WorkMedium
    {
        return match (true) {
            $format === 'NOVEL'      => WorkMedium::NovelaLigera,
            $format === 'MOVIE'      => WorkMedium::Pelicula,
            $type === AniList::MANGA => WorkMedium::Manga,
            default                  => WorkMedium::Anime,
        };
    }

    /** Solo si llegan año, mes y día */
    private static function startDate(array $date): ?string
    {
        return isset($date['year'], $date['month'], $date['day'])
            ? self::date(sprintf('%04d-%02d-%02d', $date['year'], $date['month'], $date['day']))
            : null;
    }

    /**
     * Quien la escribe o dibuja; en un anime original, quien lo dirige. Sin ayudantes, traductores ni el resto del
     * equipo. Si no queda nadie, lo pone el editor.
     *
     * @return ImportedAuthor[]
     */
    private static function authors(array $staff): array
    {
        $role = fn(array $edge) => trim(preg_replace('/\s*\(.*$/', '', $edge['role'] ?? ''));

        $authors = collect($staff)
            ->filter(fn(array $edge) => in_array($role($edge), self::AUTHOR_ROLES, true))
            ->sortBy(fn(array $edge) => array_search($role($edge), self::AUTHOR_ROLES, true));

        if ($authors->isEmpty()) {
            // Exacto: «Director (ep 5)» solo dirigió un episodio
            $authors = collect($staff)->filter(fn(array $edge) => ($edge['role'] ?? null) === self::DIRECTOR);
        }

        return $authors
            ->pluck('node')
            ->filter(fn($person) => isset($person['id']) && (filled($person['name']['first'] ?? null) || filled($person['name']['last'] ?? null)))
            ->unique('id')
            ->take(self::AUTHORS_MAX)
            ->map(fn(array $person) => self::author($person))
            ->values()
            ->all();
    }

    private static function author(array $person): ImportedAuthor
    {
        $first = trim(($person['name']['first'] ?? '') . ' ' . ($person['name']['middle'] ?? ''));
        $last = trim($person['name']['last'] ?? '');
        $both = $first !== '' && $last !== '';

        return new ImportedAuthor(
            externalId: (string) $person['id'],
            name: Str::limit($first ?: $last, self::NAME_MAX, ''),
            birthYear: self::year($person['dateOfBirth']['year'] ?? null),
            description: self::description($person['description'] ?? null),
            // Con el apellido delante, como lo guarda VNDB
            alternativeName: $both ? "{$last} {$first}" : null,
            lastName: $both ? Str::limit($last, self::NAME_MAX, '') : null,
        );
    }

    /** @return string[] Primero los géneros; si faltan, las etiquetas más relevantes, sin las de adultos ni las que destripan la historia */
    private static function mediaTags(AniListWork $media): array
    {
        $tags = collect($media->tags)
            ->filter(fn(array $tag) => ($tag['rank'] ?? 0) >= self::TAG_RANK
                && ($tag['isMediaSpoiler'] ?? true) === false
                && ($tag['isGeneralSpoiler'] ?? true) === false
                && ($tag['isAdult'] ?? true) === false)
            ->sortByDesc('rank')
            ->pluck('name')
            ->all();

        return array_slice(self::tags([...$media->genres, ...$tags]), 0, self::MAX_TAGS);
    }

    /** Los del medio (WorkDetails). Sin temporadas: en AniList cada temporada es otra ficha */
    private static function details(AniListWork $media, WorkMedium $medium): array
    {
        return array_filter([
            'episodes' => $media->episodes,
            'chapters' => $media->chapters,
            'volumes'  => $media->volumes,
            // En un anime son los minutos de cada episodio
            'duration' => $medium === WorkMedium::Pelicula ? $media->minutes : null,
            'studio'   => implode(', ', array_column($media->studios, 'name')),
            'state'    => match ($media->status) {
                'FINISHED'  => MediumState::Completed->value,
                'RELEASING' => MediumState::Ongoing->value,
                'HIATUS'    => MediumState::Onhiatus->value,
                'CANCELLED' => MediumState::Cancelled->value,
                default     => null,
            },
        ]);
    }

    /** Solo páginas oficiales (no redes ni plataformas), y solo https: las demás no se guardan */
    private static function links(array $links): array
    {
        return collect($links)
            ->filter(fn(array $link) => ($link['site'] ?? null) === 'Official Site' && mb_strlen($link['url'] ?? '') <= WorkLink::URL_MAX)
            // Con su dominio: una obra puede tener varias
            ->map(fn(array $link) => [
                'label' => Str::limit($link['site'] . ' · ' . preg_replace('/^www\./', '', (string) parse_url($link['url'], PHP_URL_HOST)), WorkLink::LABEL_MAX, ''),
                'url'   => $link['url'],
            ])
            ->filter(fn(array $link) => WorkLink::from($link) !== null)
            ->unique('url')
            ->take(WorkLink::MAX)
            ->values()
            ->all();
    }

    /** Solo de su servidor. La genérica que ponen cuando no hay portada no cuenta */
    private static function cover(?string $url): ?string
    {
        return $url !== null
            && parse_url($url, PHP_URL_SCHEME) === 'https'
            && in_array(parse_url($url, PHP_URL_HOST), AniList::COVER_HOSTS, true)
            && ! str_contains($url, '/default.')
                ? $url
                : null;
    }

    /** Sin HTML, sin marcas de Markdown (los enlaces dejan su texto) y sin lo que va dentro de ~!…!~, también si no está cerrado */
    private static function description(?string $text): ?string
    {
        if ($text === null) {
            return null;
        }

        $text = preg_replace('/~!.*?(!~|$)/s', '', $text);
        $text = preg_replace('/\[([^\]]*)\]\((?:[^()]|\([^()]*\))*\)/', '$1', $text);
        $text = preg_replace('/(\*\*|__)(.+?)\1/s', '$2', $text);

        return self::text($text);
    }
}
