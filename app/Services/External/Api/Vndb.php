<?php

namespace App\Services\External\Api;

use App\DTO\Vndb\VndbWork;
use App\Services\External\ApiSource;
use Illuminate\Support\Facades\Cache;
use Override;

/**
 * Novelas visuales (https://api.vndb.org/kana). Datos públicos: sin clave ni cuenta, con licencia ODbL
 * (ExternalSource::license). Plan y condiciones: .claude/plans/ultimate/04-vndb.md
 *
 * Campos y filtros son fijos: del navegador solo llega el texto o el id.
 */
final class Vndb extends ApiSource
{
    /** Forma de sus ids: «v2002». La usan la ruta y el formulario */
    public const string ID = 'v[1-9][0-9]{0,6}';

    /** Servidor de imágenes de VNDB: el único del que se enseñan o copian portadas */
    public const array COVER_HOSTS = ['t.vndb.org'];

    private const string IMAGE = 'image{url,thumbnail,sexual,violence,votecount}';

    private const string SEARCH_FIELDS = 'title,released,titles{lang,title,official},developers{name},' . self::IMAGE;

    private const string NOVEL_FIELDS = 'title,alttitle,released,devstatus,length_minutes,description,aliases,'
        . 'titles{lang,title,latin,official},developers{id,name,description},staff{id,eid,role,note,name,description},'
        . 'tags{name,category,rating,spoiler,lie},extlinks{name,label,url},' . self::IMAGE;

    /**
     * Sin obras para adultos, salvo que se pidan (ApiSource::allowsAdult): ningún lanzamiento con contenido erótico.
     * No se usa `minage`: Steins;Gate tiene lanzamientos de 18 años sin ese contenido.
     */
    private const array NOT_ADULT = ['release', '!=', ['has_ero', '=', 1]];

    /** Búsquedas: 24 h. Obra elegida: 1 h, lo que dura confirmar los datos antes de añadirla */
    private const int SEARCH_TTL = 86400;
    private const int NOVEL_TTL = 3600;
    /** Cambiar la versión cuando cambien los campos: lo guardado antes ya no sirve */
    public const string SEARCH_CACHE = 'vndb.search.v1.';
    public const string NOVEL_CACHE = 'vndb.novel.v2.';

    /** VNDB permite 200 llamadas cada 5 minutos (comprobado el 2026-12-20): con esto no pasamos de 100 */
    protected float $minInterval = 3.0;

    public function __construct()
    {
        parent::__construct('VNDB', 'https://api.vndb.org/kana');
    }

    /** Encendida en .env (VNDB_ENABLED) */
    public static function enabled(): bool
    {
        return (bool) config('services.vndb.enabled');
    }

    /** Las 10 que más se parecen, tal como llegan. Para pedir una entera: fetch($result['id']) */
    #[Override]
    public function search(string $search, bool $adult = false): array
    {
        $search = trim($search);

        return Cache::remember(self::SEARCH_CACHE . ($adult ? 'adult.' : '') . md5(mb_strtolower($search)), self::SEARCH_TTL, fn() => $this->novels(
            ['search', '=', $search],
            self::SEARCH_FIELDS,
            ['sort' => 'searchrank', 'results' => 10],
            $adult,
        ));
    }

    /**
     * Elegir y añadir piden la misma obra: la segunda vez sale de la caché, sin llamar a VNDB.
     * null si no existe o es para adultos: el filtro va en la propia petición, así que enviar el id a mano no lo salta.
     */
    public function fetch(string $id, bool $adult = false): ?VndbWork
    {
        if (preg_match('/^' . self::ID . '$/D', $id) !== 1) {
            return null;
        }

        return Cache::remember(self::NOVEL_CACHE . ($adult ? 'adult.' : '') . $id, self::NOVEL_TTL, function () use ($id, $adult) {
            $novel = $this->novels(['id', '=', $id], self::NOVEL_FIELDS, ['results' => 1])[0] ?? null;

            if ($novel) {
                return VndbWork::fromApi($novel);
            }

            // VNDB no dice si una obra es para adultos: si con el filtro no llega y sin él sí, lo es
            $novel = $adult ? ($this->novels(['id', '=', $id], self::NOVEL_FIELDS, ['results' => 1], true)[0] ?? null) : null;

            return $novel ? VndbWork::fromApi($novel, isAdult: true) : null;
        });
    }

    /** @param bool $adult Sin el filtro de obras para adultos */
    private function novels(array $filter, string $fields, array $options, bool $adult = false): array
    {
        return $this->send("{$this->url}/vn", [
            'filters' => $adult ? $filter : ['and', $filter, self::NOT_ADULT],
            'fields'  => $fields,
            ...$options,
        ])['results'] ?? [];
    }
}
