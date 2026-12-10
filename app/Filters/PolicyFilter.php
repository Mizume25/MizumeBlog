<?php

namespace App\Filters;

use Illuminate\Database\Eloquent\Builder;

class PolicyFilter
{
    public function __construct(private array $filters) {}

    /** ?search= busca en el título de la política, en cualquier idioma. */
    public function apply(Builder $query): Builder
    {
        $query->when($this->filters['search'] ?? null, fn($q, $v) => $q->searchTitle($v));

        return $query;
    }
}
