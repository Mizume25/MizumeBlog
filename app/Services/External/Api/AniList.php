<?php

namespace App\Services\External\Api;

use App\Services\External\ApiSource;
use Illuminate\Support\Facades\Cache;
use Override;

/**
 * Anime, manga y novelas ligeras. Datos públicos: sin clave ni cuenta.
 * En construcción: de momento solo busca. Plan y condiciones: .claude/plans/ultimate/03-anilist.md
 */
final class AniList extends ApiSource
{
    /**
     * Lo justo para elegir. Sin obras para adultos (hasta tener el filtro por edad) ni vídeos musicales.
     * La consulta es fija: del navegador solo llega el texto.
     */
    private const string SEARCH = <<<'GQL'
    query Search($search: String!, $type: MediaType) {
      Page(page: 1, perPage: 10) {
        media(search: $search, type: $type, isAdult: false, format_not: MUSIC, sort: SEARCH_MATCH) {
          id
          type
          format
          siteUrl
          title { romaji english }
          startDate { year }
          coverImage { large }
        }
      }
    }
    GQL;

    /** Valores de MediaType en AniList, para limitar la búsqueda */
    public const string ANIME = 'ANIME';
    public const string MANGA = 'MANGA';

    /** Búsquedas: 24 h */
    private const int SEARCH_TTL = 86400;

    /** AniList permite 30 llamadas por minuto (comprobado el 2026-12-20): con esto no pasamos de 20 */
    protected float $minInterval = 3.0;

    public function __construct()
    {
        parent::__construct('AniList', 'https://graphql.anilist.co');
    }

    /**
     * Obras que coinciden, las más parecidas primero. Sin $type, anime y manga juntos.
     *
     * @param self::ANIME|self::MANGA|null $type
     */
    #[Override]
    public function search(string $search, ?string $type = null): array
    {
        $search = trim($search);

        // Con «type: null» AniList no devuelve nada: si no hay tipo, la variable no se envía
        $variables = ['search' => $search, ...($type !== null ? ['type' => $type] : [])];

        $key = 'anilist.search.' . strtolower($type ?? 'all') . '.' . md5(mb_strtolower($search));

        return Cache::remember($key, self::SEARCH_TTL, fn() => $this->graphql(self::SEARCH, $variables)['Page']['media'] ?? []);
    }

    #[Override]
    public function attribution(): void
    {
        throw new \Exception('Not implemented');
    }
}
