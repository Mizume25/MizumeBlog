<?php

namespace App\Services\External\Api;

use App\Services\External\ApiSource;
use Override;

/** Pendiente de implementar (apis_externas.md): todavía no la usa nadie */
final class AniList extends ApiSource
{
    public function __construct()
    {
        parent::__construct('AniList', 'https://graphql.anilist.co');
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
