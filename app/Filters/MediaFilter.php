<?php

namespace App\Filters;

use App\Enums\MediaType;
use Illuminate\Database\Eloquent\Builder;

class MediaFilter
{
    public function __construct(private array $filters) {}

    public function apply(Builder $query): Builder
    {
        return $query
            ->when(
                MediaType::tryFrom($this->filters['type'] ?? ''),
                fn($q, MediaType $type) => $q->onCollection($type)
            )
            ->when(
                $this->filters['search_name'] ?? null,
                fn($q, $v) => $q->searchName($v)
            )
            ->when(
                $this->filters['search_artist'] ?? null,
                fn($q, $v) => $q->searchArtist($v)
            )
            ->when(
                $this->filters['work'] ?? null,
                fn($q, $v) => $q->ofWork((int) $v)
            );
    }
}
