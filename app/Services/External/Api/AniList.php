<?php

namespace App\Services\External\Api;

use App\Services\External\ApiSource;
use Override;

final class AniList extends ApiSource
{
   
  

    /*** Name */
    public function __construct()
    {
        parent::__construct('OpenLibrary', 'https://openlibrary.org/search.json/');
    }

    #[Override]
    public function search(string $search): array
    {   
        return [];
    }

    #[Override]
    public function attribution(): void
    {
        throw new \Exception('Not implemented');
    }
}
