<?php

namespace App\Services\External\Api;

use App\DTO\AniList\AniListWork;
use App\Enums\WorkMedium;
use App\Services\External\ApiSource;
use Illuminate\Support\Facades\Cache;
use Override;

/**
 * Anime, manga, novelas ligeras y películas (https://docs.anilist.co). Datos públicos: sin clave ni cuenta.
 * Plan y condiciones: .claude/plans/ultimate/03-anilist.md. Sin copias en masa, sin listas de seguimiento y sin copiar sus portadas.
 */
final class AniList extends ApiSource
{
    /**
     * Lo justo para elegir. Sin vídeos musicales ni, salvo que se pidan (ApiSource::allowsAdult), obras para adultos.
     * La consulta es fija: del navegador solo llega el texto.
     */
    private const string SEARCH = <<<'GQL'
    query Search($search: String!, $type: MediaType) {
      Page(page: 1, perPage: 10) {
        media(search: $search, type: $type, isAdult: false, format_not: MUSIC, sort: SEARCH_MATCH) {
          id
          type
          format
          isAdult
          siteUrl
          title { romaji english }
          startDate { year }
          coverImage { large }
          staff(sort: [RELEVANCE], perPage: 5) { edges { role node { id name { first middle last } } } }
        }
      }
    }
    GQL;

    /**
     * Una obra entera. Con Page y los mismos filtros que al buscar: si es para adultos o no existe llega vacío,
     * así que enviar el id a mano no los salta.
     */
    private const string MEDIA = <<<'GQL'
    query Media($id: Int!) {
      Page(page: 1, perPage: 1) {
        media(id: $id, isAdult: false, format_not: MUSIC) {
          id
          type
          format
          isAdult
          status
          siteUrl
          title { romaji english native }
          synonyms
          description(asHtml: false)
          startDate { year month day }
          episodes
          chapters
          volumes
          duration
          genres
          tags { name rank isMediaSpoiler isGeneralSpoiler isAdult }
          studios(isMain: true) { nodes { name } }
          externalLinks { site url type }
          coverImage { extraLarge }
          staff(sort: [RELEVANCE], perPage: 25) {
            edges { role node { id name { first middle last } dateOfBirth { year } description(asHtml: false) } }
          }
        }
      }
    }
    GQL;

    /** Medios que puede tener una obra de AniList */
    public const array MEDIUMS = [WorkMedium::Anime, WorkMedium::Manga, WorkMedium::NovelaLigera, WorkMedium::Pelicula];

    /** Servidor de imágenes de AniList: el único del que se enlazan portadas */
    public const array COVER_HOSTS = ['s4.anilist.co'];

    /** Int de GraphQL: 32 bits */
    public const int MAX_ID = 2147483647;

    /** Valores de MediaType en AniList, para limitar la búsqueda */
    public const string ANIME = 'ANIME';
    public const string MANGA = 'MANGA';

    /** Búsquedas: 24 h. Obra elegida: 1 h, lo que dura confirmar los datos antes de añadirla */
    private const int SEARCH_TTL = 86400;
    private const int MEDIA_TTL = 3600;
    /** Cambiar la versión cuando cambien los campos: lo guardado antes ya no sirve */
    private const string SEARCH_CACHE = 'anilist.search.v3.';
    private const string MEDIA_CACHE = 'anilist.media.v2.';

    /** Lo que excluye las obras para adultos de las dos consultas */
    private const string NOT_ADULT = 'isAdult: false, ';

    /** AniList permite 30 llamadas por minuto (comprobado el 2026-12-20): con esto no pasamos de 20 */
    protected float $minInterval = 3.0;

    public function __construct()
    {
        parent::__construct('AniList', 'https://graphql.anilist.co');
    }

    /** Encendida en .env (ANILIST_ENABLED) */
    public static function enabled(): bool
    {
        return (bool) config('services.anilist.enabled');
    }

    /**
     * Obras que coinciden, las más parecidas primero. Sin $type, anime y manga juntos.
     *
     * @param self::ANIME|self::MANGA|null $type
     */
    #[Override]
    public function search(string $search, ?string $type = null, bool $adult = false): array
    {
        $search = trim($search);

        // Con «type: null» AniList no devuelve nada: si no hay tipo, la variable no se envía
        $variables = ['search' => $search, ...($type !== null ? ['type' => $type] : [])];

        $key = self::SEARCH_CACHE . ($adult ? 'adult.' : '') . strtolower($type ?? 'all') . '.' . md5(mb_strtolower($search));

        return Cache::remember($key, self::SEARCH_TTL, fn() => $this->graphql(self::query(self::SEARCH, $adult), $variables)['Page']['media'] ?? []);
    }

    /** Elegir y añadir piden la misma obra: la segunda vez sale de la caché. null si no existe, es para adultos o un vídeo musical */
    public function fetch(int $id, bool $adult = false): ?AniListWork
    {
        if ($id < 1 || $id > self::MAX_ID) {
            return null;
        }

        return Cache::remember(self::MEDIA_CACHE . ($adult ? 'adult.' : '') . $id, self::MEDIA_TTL, function () use ($id, $adult) {
            $media = $this->graphql(self::query(self::MEDIA, $adult), ['id' => $id])['Page']['media'][0] ?? null;

            return $media ? AniListWork::fromApi($media) : null;
        });
    }

    /** Con $adult, sin el filtro de obras para adultos (llegan marcadas con isAdult) */
    private static function query(string $query, bool $adult): string
    {
        return $adult ? str_replace(self::NOT_ADULT, '', $query) : $query;
    }
}
