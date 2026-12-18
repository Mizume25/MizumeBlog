<?php

namespace App\Services\External\Api;

use App\DTO\HardCover\HardCoverWork;
use App\Services\External\ApiAuthException;
use App\Services\External\ApiSource;
use Illuminate\Support\Facades\Cache;
use Override;
use RuntimeException;
use Illuminate\Http\Client\ConnectionException;

final class HardCover extends ApiSource
{
    private const string SEARCH = <<<'GQL'
    query Search($text: String!) {
      search(query: $text, query_type: "Book", per_page: 10) { error results }
    }
    GQL;

    private const string BOOK = <<<'GQL'
    query Book($id: Int!) {
      books(where: {id: {_eq: $id}}, limit: 1) {
        id
        canonical_id
        book_status_id
        title
        book_category_id
        description
        release_date
        image { url }
        cached_tags
        contributions(where: {contributor_role: {slug: {_eq: "author"}}}) {
          author { id name bio born_year }
        }
        editions(distinct_on: title, order_by: {title: asc}, limit: 100) { title }
      }
    }
    GQL;

    public function __construct()
    {
        parent::__construct('HardCover', 'https://api.hardcover.app/v1/graphql');
    }

    /** Con la clave en .env (HARD_COVER_KEY) */
    public static function enabled(): bool
    {
        return filled(config('services.hard_cover.key'));
    }

    /** Marca de sus portadas copiadas (Media::IMPORTED_FROM) y comienzo de sus enlaces, para encontrarlas todas */
    public const string SOURCE_KEY = 'hardcover';
    public const string SITE = 'https://hardcover.app/';

    /** Servidor de imágenes de Hardcover: el único del que se copian portadas */
    public const array COVER_HOSTS = ['assets.hardcover.app'];

    /** Copiar portadas solo con su permiso (HARD_COVER_COPY_COVERS). Si no, se enseñan en el diálogo y nada más */
    public static function copiesCovers(): bool
    {
        return (bool) config('services.hard_cover.copy_covers');
    }

    /** Búsquedas: 24 h. Libro elegido: 1 h, lo que dura confirmar los datos antes de añadirlo */
    private const int SEARCH_TTL = 86400;
    private const int BOOK_TTL = 3600;
    /** Cambiar la versión cuando cambien los campos de HardCoverWork: lo guardado antes ya no sirve */
    public const string BOOK_CACHE = 'hardcover.book.v2.';

    /** Cada libro está en ['hits'][n]['document']. Para pedirlo entero: fetch($document['id']) */
    #[Override]
    public function search(string $search): array
    {
        $key = 'hardcover.search.' . md5(mb_strtolower(trim($search)));

        return Cache::remember($key, self::SEARCH_TTL, fn() => $this->query(self::SEARCH, ['text' => $search])['search']['results'] ?? []);
    }

    /** book_status_id de una ficha borrada en Hardcover */
    private const int STATUS_DELETED = 3;

    /**
     * Elegir y añadir piden el mismo libro: la segunda vez sale de la caché, sin llamar a Hardcover.
     * Si la ficha se fusionó con otra (canonical_id), se usa la buena: un solo salto, sin seguir cadenas.
     * Una ficha borrada en Hardcover cuenta como que no existe.
     */
    public function fetch(int $id): ?HardCoverWork
    {
        return Cache::remember(self::BOOK_CACHE . $id, self::BOOK_TTL, function () use ($id) {
            $book = $this->book($id);

            if (($canonical = $book['canonical_id'] ?? null) && $canonical !== $id) {
                $book = $this->book((int) $canonical);
            }

            return $book && ($book['book_status_id'] ?? null) !== self::STATUS_DELETED
                ? HardCoverWork::fromApi($book)
                : null;
        });
    }

    private function book(int $id): ?array
    {
        return $this->query(self::BOOK, ['id' => $id])['books'][0] ?? null;
    }

    #[Override]
    public function attribution(): void
    {
        throw new \Exception('Not implemented');
    }

    /**
     * GraphQL: siempre POST, y puede responder 200 con errores dentro.
     * Cada llamada espera su turno (límite global) y un 429 frena a toda la web (ApiSource::pause).
     */
    private function query(string $query, array $variables): array
    {
        $this->waitTurn();

        try {
            $response = $this->http()
                ->withToken((string) config('services.hard_cover.key'))
                ->post($this->url, ['query' => $query, 'variables' => $variables]);
        } catch (ConnectionException $e) {
            throw new RuntimeException('No se pudo conectar con Hardcover.', previous: $e);
        }

        $status = $response->status();

        if (in_array($status, [401, 403], true)) {
            throw new ApiAuthException("Hardcover rechaza la clave (HTTP {$status}): revisa HARD_COVER_KEY.");
        }

        if ($status === 429) {
            throw $this->pause($response->header('Retry-After'));
        }

        if ($response->failed()) {
            throw new RuntimeException("No se pudo consultar Hardcover (HTTP {$status}).");
        }

        $data = $response->json();

        if (! is_array($data)) {
            throw new RuntimeException('Hardcover ha respondido algo que no es JSON.');
        }

        if (isset($data['errors'])) {
            throw new RuntimeException('Hardcover: ' . json_encode($data['errors']));
        }

        return $data['data'] ?? [];
    }
}
