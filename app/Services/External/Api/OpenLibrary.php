<?php

namespace App\Services\External\Api;

use App\Services\External\ApiSource;
use Override;
use Symfony\Component\HttpClient\HttpClient;
use Symfony\Contracts\HttpClient\Exception\ExceptionInterface;
use RuntimeException;
final class OpenLibrary extends ApiSource
{
    /** Servicio de Api */
    private const string BOOKSEARCH = 'search.json';

    /*** Name */
    public function __construct()
    {
        parent::__construct('OpenLibrary', 'https://openlibrary.org/search.json/');
    }

    #[Override]
    public function search(string $search): array
    {
        try {
            $response = $this->client->request('GET', $this->url, [
                'query' => ['q' => $search], 
            ]);

            return $response->toArray();
        } catch (ExceptionInterface $e) { 
            $this->logger->error('Fallo en la búsqueda', [
                'search'    => $search,
                'exception' => $e,
            ]);

            throw new RuntimeException('No se pudo consultar la API.', previous: $e);
        }
    }

    #[Override]
    public function attribution(): void
    {
        throw new \Exception('Not implemented');
    }
}
